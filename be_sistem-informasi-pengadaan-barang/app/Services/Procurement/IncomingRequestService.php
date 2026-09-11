<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IncomingRequestService
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    private const STATUS_VARIANTS = [
        'diajukan' => ['diajukan', 'Diajukan'],
        'menunggu_verifikasi_biro_2' => [
            'menunggu_verifikasi_biro_2',
            'Menunggu Verifikasi',
            'Menunggu Verifikasi Biro 2',
        ],
        'menunggu_approval_kepala_biro_2' => [
            'menunggu_approval_kepala_biro_2',
            'Pending Kepala Biro',
            'Pending Kepala Biro 2',
        ],
        'menunggu_approval_wr2' => ['menunggu_approval_wr2', 'Pending WR2'],
        'revisi_unit_pemohon' => ['revisi_unit_pemohon', 'Revisi', 'Revisi Unit Pemohon'],
        'disetujui' => ['disetujui', 'Disetujui'],
        'ditolak' => ['ditolak', 'Ditolak'],
        'diproses_pembelian' => ['diproses_pembelian', 'Diproses Pembelian'],
        'selesai' => ['selesai', 'Selesai'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
    ];

    private const STATUS_BOLEH_DIVERIFIKASI_BIRO_2 = [
        'diajukan',
        'menunggu_verifikasi_biro_2',
    ];

    private const STATUS_BOLEH_DIPUTUSKAN_KEPALA_BIRO_2 = [
        'menunggu_approval_kepala_biro_2',
    ];

    private const STATUS_BOLEH_DIPUTUSKAN_WR2 = [
        'menunggu_approval_wr2',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, PermohonanPengadaan>
     */
    public function daftar(array $filters): Collection
    {
        $query = $this->queryDenganRelasi();

        if (! empty($filters['q'])) {
            $search = trim((string) $filters['q']);
            $possibleId = $this->extractId($search);

            $query->where(function (Builder $query) use ($search, $possibleId): void {
                $query
                    ->where('alasan', 'like', "%{$search}%")
                    ->orWhere('unit_pemohon', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->where('user_name', 'like', "%{$search}%"))
                    ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                        ->where('nama_barang', 'like', "%{$search}%"));

                if ($possibleId !== null) {
                    $query->orWhere('permohonan_id', $possibleId);
                }
            });
        }

        if (! empty($filters['status'])) {
            $query->whereIn('permohonan_status', $this->statusVariants((string) $filters['status']));
        }

        if (! empty($filters['unit'])) {
            $unit = trim((string) $filters['unit']);
            $query->where(function (Builder $query) use ($unit): void {
                $query
                    ->where('unit_pemohon', $unit)
                    ->orWhere(function (Builder $fallback) use ($unit): void {
                        $fallback
                            ->whereNull('unit_pemohon')
                            ->whereHas('user', fn (Builder $user) => $user->where('user_name', $unit));
                    });
            });
        }

        if (! empty($filters['prioritas'])) {
            $query->whereRaw('LOWER(prioritas) = ?', [$filters['prioritas']]);
        }

        return $query
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id')
            ->limit((int) ($filters['limit'] ?? 100))
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        $activeSlaRequests = $this->activeSlaRequests();
        $urgentSlaRequests = $activeSlaRequests
            ->filter(fn (PermohonanPengadaan $request): bool => (int) $request->ringkasanSla()['days_remaining'] <= 1
            );
        $urgent = $this->untouchedVerificationRequests($urgentSlaRequests)
            ->sort(fn (PermohonanPengadaan $left, PermohonanPengadaan $right): int => $this->compareUrgentRequests($left, $right));

        return [
            'summary' => [
                'permohonan_baru' => PermohonanPengadaan::query()
                    ->whereDate('tgl_pengajuan', today())
                    ->count(),
                'menunggu_verifikasi' => $this->countByStatus('menunggu_verifikasi_biro_2', true),
                'menunggu_approval' => $this->countByStatus('menunggu_approval_kepala_biro_2'),
                'sla_mendekati_deadline' => $urgentSlaRequests->count(),
            ],
            'urgent_items' => $urgent
                ->take(3)
                ->map(fn (PermohonanPengadaan $request): array => $this->urgentItem($request))
                ->values(),
            'filters' => [
                'units' => PermohonanPengadaan::query()
                    ->whereNotNull('unit_pemohon')
                    ->where('unit_pemohon', '<>', '')
                    ->distinct()
                    ->orderBy('unit_pemohon')
                    ->pluck('unit_pemohon'),
                'priorities' => array_keys(PermohonanPengadaan::SLA_HARI),
                'statuses' => array_keys(self::STATUS_VARIANTS),
            ],
            'sla_rules' => PermohonanPengadaan::SLA_HARI,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function putuskan(PermohonanPengadaan $request, array $data): PermohonanPengadaan
    {
        return DB::transaction(function () use ($request, $data): PermohonanPengadaan {
            $lockedRequest = PermohonanPengadaan::query()
                ->lockForUpdate()
                ->findOrFail($request->permohonan_id);
            [$actor, $approvalLevel, $decisionRole, $legacyMode] = $this->decisionContext($data, $lockedRequest);

            $allowedStatuses = match ($approvalLevel) {
                ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2 => self::STATUS_BOLEH_DIVERIFIKASI_BIRO_2,
                ApprovalPengadaan::LEVEL_KEPALA_BIRO_2 => $legacyMode
                    ? [...self::STATUS_BOLEH_DIVERIFIKASI_BIRO_2, ...self::STATUS_BOLEH_DIPUTUSKAN_KEPALA_BIRO_2]
                    : self::STATUS_BOLEH_DIPUTUSKAN_KEPALA_BIRO_2,
                ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2 => self::STATUS_BOLEH_DIPUTUSKAN_WR2,
                default => [],
            };

            if (! in_array($lockedRequest->statusNormal(), $allowedStatuses, true)) {
                throw new DomainException(sprintf(
                    'Permohonan pada tahap ini tidak dapat diproses oleh %s.',
                    $this->decisionRoleLabel($decisionRole)
                ));
            }

            if ($approvalLevel === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                && ! $legacyMode
                && ! $this->hasCompletedLogisticsVerification($lockedRequest)) {
                throw new DomainException(
                    'Permohonan belum memiliki verifikasi Logistik yang disetujui.'
                );
            }

            if ($actor?->role?->code() === Role::WAKIL_REKTOR_2
                && (int) $lockedRequest->user_id === (int) $actor->user_id) {
                throw new DomainException('WR2 tidak dapat melakukan self-approval atas permohonan yang dibuat sendiri.');
            }

            $decision = (string) $data['keputusan'];
            $requiresWr2 = $approvalLevel === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                && $decision === 'disetujui'
                && (bool) ($data['perlu_approval_wr2'] ?? false);

            ApprovalPengadaan::query()->updateOrCreate(
                [
                    'permohonan_id' => $lockedRequest->permohonan_id,
                    'approval_level' => $approvalLevel,
                ],
                [
                    'user_id' => $actor?->user_id,
                    'approval_status' => $decision,
                    'catatan' => $data['catatan'] ?? null,
                    'perlu_approval_wr2' => $requiresWr2,
                    'diputuskan_pada' => now(),
                ]
            );

            $nextStatus = match ($approvalLevel) {
                ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2 => match ($decision) {
                    'disetujui' => 'menunggu_approval_kepala_biro_2',
                    'ditolak' => 'ditolak',
                    'revisi' => 'revisi_unit_pemohon',
                },
                ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2 => match ($decision) {
                    'disetujui' => 'disetujui',
                    'ditolak' => 'ditolak',
                    'revisi' => 'revisi_unit_pemohon',
                },
                ApprovalPengadaan::LEVEL_KEPALA_BIRO_2 => match ($decision) {
                    'disetujui' => $requiresWr2 ? 'menunggu_approval_wr2' : 'disetujui',
                    'ditolak' => 'ditolak',
                    'revisi' => 'revisi_unit_pemohon',
                },
                default => throw new DomainException('Level keputusan permohonan tidak valid.'),
            };

            $lockedRequest->update([
                'permohonan_status' => $nextStatus,
            ]);

            [$action, $actionLabel] = match ($decision) {
                'disetujui' => [
                    'approve',
                    match ($approvalLevel) {
                        ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2 => 'memverifikasi permohonan dan meneruskan ke Kepala Biro 2',
                        ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2 => 'menyetujui permohonan sebagai keputusan final',
                        default => $requiresWr2
                            ? 'menyetujui permohonan dan meneruskan ke WR2'
                            : 'menyetujui permohonan',
                    },
                ],
                'ditolak' => ['reject', 'menolak permohonan'],
                'revisi' => ['request_revision', 'meminta revisi permohonan'],
            };

            $this->auditLog->record([
                'user_id' => $actor?->user_id,
                'actor_name' => $actor?->user_name ?? $this->decisionRoleLabel($decisionRole),
                'actor_role' => $actor?->role?->role_name ?? $this->decisionRoleLabel($decisionRole),
                'module' => 'approval',
                'action' => $action,
                'action_label' => $actionLabel,
                'reference' => $lockedRequest->kodePermohonan(),
                'description' => $lockedRequest->kodePermohonan().' → status menjadi '.$nextStatus,
            ]);

            return $lockedRequest->refresh()->load([
                'user',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
            ]);
        });
    }

    /**
     * Resolve the authenticated decision maker. The nullable fallback keeps
     * the pre-auth demo contract usable for direct service calls; HTTP routes
     * are protected by auth and role middleware.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: User|null, 1: int, 2: string, 3: bool}
     */
    private function decisionContext(array $data, PermohonanPengadaan $request): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User && ! empty($data['user_id'])) {
            $actor = User::query()->with('role')->find((int) $data['user_id']);
        }

        if (! $actor instanceof User) {
            // Existing service-level fixtures predate authenticated roles and
            // retain the former direct Head of Bureau contract.
            return [null, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2, Role::KEPALA_BIRO_2, true];
        }

        return match ($actor->role?->code()) {
            Role::UNIT_LOGISTIK_INVENTARIS => [
                $actor,
                ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
                Role::UNIT_LOGISTIK_INVENTARIS,
                false,
            ],
            Role::KEPALA_BIRO_2 => [
                $actor,
                ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
                Role::KEPALA_BIRO_2,
                false,
            ],
            Role::WAKIL_REKTOR_2 => [
                $actor,
                ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
                Role::WAKIL_REKTOR_2,
                false,
            ],
            Role::ADMIN => match ($request->statusNormal()) {
                'diajukan', 'menunggu_verifikasi_biro_2' => [
                    $actor,
                    ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
                    Role::UNIT_LOGISTIK_INVENTARIS,
                    false,
                ],
                'menunggu_approval_kepala_biro_2' => [
                    $actor,
                    ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
                    Role::KEPALA_BIRO_2,
                    false,
                ],
                'menunggu_approval_wr2' => [
                    $actor,
                    ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
                    Role::WAKIL_REKTOR_2,
                    false,
                ],
                default => throw new DomainException('Permohonan pada tahap ini tidak dapat diproses oleh Admin.'),
            },
            default => throw new DomainException('Role akun tidak dapat melakukan approval permohonan.'),
        };
    }

    private function decisionRoleLabel(string $roleCode): string
    {
        return match ($roleCode) {
            Role::UNIT_LOGISTIK_INVENTARIS => 'Unit Logistik & Inventaris Biro 2',
            Role::WAKIL_REKTOR_2 => 'Wakil Rektor 2',
            default => 'Kepala Biro 2',
        };
    }

    private function hasCompletedLogisticsVerification(PermohonanPengadaan $request): bool
    {
        return $request->approvalPengadaan()
            ->where('approval_level', ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2)
            ->whereIn('approval_status', ['disetujui', 'Disetujui'])
            ->exists();
    }

    private function queryDenganRelasi(): Builder
    {
        return PermohonanPengadaan::query()->with([
            'user',
            'detailBarangPengadaan',
            'approvalPengadaan.user',
        ]);
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function activeSlaRequests(): Collection
    {
        $statuses = collect(PermohonanPengadaan::STATUS_AKTIF_SLA)
            ->flatMap(fn (string $status): array => $this->statusVariants($status))
            ->unique()
            ->values()
            ->all();

        return $this->queryDenganRelasi()
            ->whereIn('permohonan_status', $statuses)
            ->get();
    }

    /**
     * The urgent panel is reserved for requests that have not entered a
     * checking or approval activity yet. The initial Biro 2 verification
     * stages are represented by the request status, while an approval record
     * is the persisted activity marker for a decision.
     *
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return Collection<int, PermohonanPengadaan>
     */
    private function untouchedVerificationRequests(Collection $requests): Collection
    {
        return $requests
            ->filter(function (PermohonanPengadaan $request): bool {
                return in_array($request->statusNormal(), [
                    'diajukan',
                    'menunggu_verifikasi_biro_2',
                ], true) && $request->approvalPengadaan->isEmpty();
            })
            ->values();
    }

    private function compareUrgentRequests(PermohonanPengadaan $left, PermohonanPengadaan $right): int
    {
        $leftRemaining = (int) $left->ringkasanSla()['days_remaining'];
        $rightRemaining = (int) $right->ringkasanSla()['days_remaining'];

        if ($leftRemaining !== $rightRemaining) {
            return $leftRemaining <=> $rightRemaining;
        }

        $leftDate = $left->tgl_pengajuan?->getTimestamp() ?? 0;
        $rightDate = $right->tgl_pengajuan?->getTimestamp() ?? 0;

        if ($leftDate !== $rightDate) {
            return $rightDate <=> $leftDate;
        }

        return $right->permohonan_id <=> $left->permohonan_id;
    }

    private function countByStatus(string $status, bool $includeSubmitted = false): int
    {
        $statuses = $this->statusVariants($status);

        if ($includeSubmitted) {
            $statuses = [...$statuses, ...$this->statusVariants('diajukan')];
        }

        return PermohonanPengadaan::query()
            ->whereIn('permohonan_status', array_unique($statuses))
            ->count();
    }

    /**
     * @return array<int, string>
     */
    private function statusVariants(string $status): array
    {
        $normalized = strtolower(trim($status));
        $normalized = match ($normalized) {
            'menunggu verifikasi', 'menunggu verifikasi biro 2' => 'menunggu_verifikasi_biro_2',
            'pending kepala biro', 'pending kepala biro 2' => 'menunggu_approval_kepala_biro_2',
            'pending wr2' => 'menunggu_approval_wr2',
            'revisi', 'revisi unit pemohon' => 'revisi_unit_pemohon',
            default => str_replace(' ', '_', $normalized),
        };

        return self::STATUS_VARIANTS[$normalized] ?? [$status];
    }

    private function extractId(string $search): ?int
    {
        if (preg_match('/(?:PRM-\d{4}-)?(\d+)$/i', $search, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * @return array<string, mixed>
     */
    private function urgentItem(PermohonanPengadaan $request): array
    {
        $sla = $request->ringkasanSla();
        $mainItem = $request->detailBarangPengadaan->first();
        $remaining = (int) $sla['days_remaining'];

        return [
            'id' => $request->kodePermohonan(),
            'barang' => $mainItem?->nama_barang ?? '—',
            'unit' => $request->unit_pemohon ?: $request->user?->user_name ?: '—',
            'sla' => match (true) {
                $remaining < 0 => 'Terlambat '.abs($remaining).' Hari',
                $remaining === 0 => 'Jatuh Tempo Hari Ini',
                default => 'Sisa '.$remaining.' Hari',
            },
            'slaOverdue' => (bool) $sla['overdue'],
            'stage' => match ($request->statusNormal()) {
                'diajukan', 'menunggu_verifikasi_biro_2' => 'Verif. Biro 2',
                'menunggu_approval_kepala_biro_2' => 'App. Kepala Biro',
                'menunggu_approval_wr2' => 'App. WR2',
                default => '—',
            },
            'sla_deadline' => $sla['deadline'],
        ];
    }
}
