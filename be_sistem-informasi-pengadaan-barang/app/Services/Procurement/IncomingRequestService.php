<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class IncomingRequestService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly PurchaseRequestPdfService $purchaseRequestPdf,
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

    private const APPROVAL_STATUSES_SUDAH_DIPUTUSKAN = [
        'disetujui',
        'approve',
        'approved',
        'ditolak',
        'tolak',
        'rejected',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, PermohonanPengadaan>
     */
    public function daftar(array $filters): Collection
    {
        $pagination = $this->paginationFor($filters);
        $query = $this->filteredQuery($filters);
        $groups = $this->statusOrderFor(auth()->user());

        // Urutan mengikuti kewajiban role: status yang harus ditindak role ini
        // paling atas, Selesai lalu Ditolak paling akhir. Di dalam tiap
        // kelompok, urutan tanggal mengikuti pilihan Terlama (default) atau Terbaru.
        $direction = ($filters['urutan'] ?? 'terlama') === 'terbaru' ? 'desc' : 'asc';
        $rankCases = [];
        $rankBindings = [];

        foreach ($groups as $rank => $statuses) {
            $statuses = $this->expandStatuses($statuses);
            $rankCases[] = sprintf('WHEN permohonan_status IN (%s) THEN %d', $this->placeholders($statuses), $rank);
            $rankBindings = [...$rankBindings, ...$statuses];
        }

        return $query
            ->orderByRaw('CASE '.implode(' ', $rankCases).' ELSE '.count($groups).' END', $rankBindings)
            ->orderBy('tgl_pengajuan', $direction)
            ->orderBy('permohonan_id', $direction)
            ->forPage($pagination['current_page'], $pagination['per_page'])
            ->get();
    }

    /** @return array<int, array<int, string>> */
    private function statusOrderFor(mixed $user): array
    {
        $verifikasi = ['diajukan', 'menunggu_verifikasi_biro_2'];
        $revisi = ['revisi_unit_pemohon'];
        $pembelian = ['disetujui', 'diproses_pembelian'];
        $kepalaBiro = ['menunggu_approval_kepala_biro_2'];
        $wr2 = ['menunggu_approval_wr2'];
        $selesai = ['selesai'];
        $ditolak = ['ditolak', 'dibatalkan'];

        // Urutan dasar mengikuti alur kerja Unit Logistik; role lain memindahkan
        // status yang menjadi kewajibannya ke posisi paling atas.
        $first = match ($user instanceof User ? $user->role?->code() : null) {
            Role::KEPALA_BIRO_2 => $kepalaBiro,
            Role::WAKIL_REKTOR_2 => $wr2,
            default => $verifikasi,
        };

        $order = [$first];
        foreach ([$verifikasi, $revisi, $pembelian, $kepalaBiro, $wr2, $selesai, $ditolak] as $group) {
            if ($group !== $first) {
                $order[] = $group;
            }
        }

        return $order;
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array<int, string>
     */
    private function expandStatuses(array $statuses): array
    {
        return array_values(array_unique(array_merge(
            ...array_map(fn (string $status): array => $this->statusVariants($status), $statuses)
        )));
    }

    /** @param  array<int, string>  $values */
    private function placeholders(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }

    /** @return array{kepala_biro_2: int, unit_logistik_inventaris: int} */
    public function pendingCounts(): array
    {
        // Use the same workflow statuses as the incoming-request summary,
        // independently of table filters and pagination.
        return [
            'kepala_biro_2' => $this->countByStatus('menunggu_approval_kepala_biro_2'),
            'unit_logistik_inventaris' => $this->countByStatus('menunggu_verifikasi_biro_2', true),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function metadata(array $filters = []): array
    {
        $pagination = $this->paginationFor($filters);
        $activeSlaRequests = $this->activeSlaRequests($filters['scope'] ?? null);
        $urgentSlaRequests = $activeSlaRequests
            ->filter(fn (PermohonanPengadaan $request): bool => (int) $request->ringkasanSla()['days_remaining'] <= 1
            );
        $urgent = $this->pendingKepalaBiro2Requests($activeSlaRequests)
            ->sort(fn (PermohonanPengadaan $left, PermohonanPengadaan $right): int => $this->compareOldestRequests($left, $right));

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
            'total' => $pagination['total'],
            'limit' => $pagination['per_page'],
            'pagination' => $pagination,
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
        $shouldRefreshPurchaseRequestPdf = false;

        $decidedRequest = DB::transaction(function () use (
            $request,
            $data,
            &$shouldRefreshPurchaseRequestPdf
        ): PermohonanPengadaan {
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

            if (! $legacyMode) {
                $this->ensureKrtDamageVerificationIfRequired($lockedRequest);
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

            if ($approvalLevel === ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2
                && ! $lockedRequest->requiresWr2Approval()) {
                throw new DomainException(
                    'Permohonan ini tidak memenuhi ambang nominal untuk approval Wakil Rektor 2.'
                );
            }

            $decision = (string) $data['keputusan'];
            // WR2 routing is a server-side business rule. The client may not
            // opt a request in or out of the additional approval stage.
            $requiresWr2 = $approvalLevel === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                && $decision === 'disetujui'
                && $lockedRequest->requiresWr2Approval();

            $approvalData = [
                'user_id' => $actor?->user_id,
                'approval_status' => $decision,
                'catatan' => $data['catatan'] ?? null,
                'perlu_approval_wr2' => $requiresWr2,
                'diputuskan_pada' => now(),
            ];
            $signatureSnapshot = $this->snapshotApprovalSignature(
                $actor,
                $lockedRequest,
                $approvalLevel,
                $decision
            );

            if ($signatureSnapshot !== null) {
                $approvalData['tanda_tangan_file'] = $signatureSnapshot;
            }

            ApprovalPengadaan::query()->updateOrCreate(
                [
                    'permohonan_id' => $lockedRequest->permohonan_id,
                    'approval_level' => $approvalLevel,
                ],
                $approvalData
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
                'actor_name' => $actor?->email ?? $this->decisionRoleLabel($decisionRole),
                'actor_role' => $actor?->role?->role_name ?? $this->decisionRoleLabel($decisionRole),
                'module' => 'approval',
                'action' => $action,
                'action_label' => $actionLabel,
                'reference' => $lockedRequest->kodePermohonan(),
                'description' => $lockedRequest->kodePermohonan().' → status menjadi '.$nextStatus,
            ]);

            $shouldRefreshPurchaseRequestPdf = $decision === 'disetujui'
                && in_array($approvalLevel, [
                    ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
                    ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
                ], true)
                && ($signatureSnapshot !== null || ApprovalPengadaan::query()
                    ->where('permohonan_id', $lockedRequest->permohonan_id)
                    ->whereIn('approval_level', [
                        ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
                        ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
                    ])
                    ->whereNotNull('tanda_tangan_file')
                    ->exists());

            return $lockedRequest->refresh()->load([
                'user',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
            ]);
        });

        if (! $shouldRefreshPurchaseRequestPdf) {
            return $decidedRequest;
        }

        $generatedPdfPath = $this->purchaseRequestPdf->store($decidedRequest);

        if ($decidedRequest->surat_permintaan_pembelian_file !== $generatedPdfPath) {
            $decidedRequest->forceFill([
                'surat_permintaan_pembelian_file' => $generatedPdfPath,
            ])->save();
        }

        return $decidedRequest->refresh()->load([
            'user',
            'detailBarangPengadaan',
            'approvalPengadaan.user',
        ]);
    }

    private function snapshotApprovalSignature(
        ?User $actor,
        PermohonanPengadaan $request,
        int $approvalLevel,
        string $decision
    ): ?string {
        if ($actor === null
            || $decision !== 'disetujui'
            || ! in_array($approvalLevel, [
                ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
                ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
            ], true)) {
            return null;
        }

        $sourcePath = trim((string) $actor->tanda_tangan_file);

        if ($sourcePath === '') {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($sourcePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
            ? $extension
            : 'png';
        $snapshotPath = sprintf(
            'procurement-requests/approval-signatures/%d/%d-%s.%s',
            $request->permohonan_id,
            $approvalLevel,
            Str::uuid()->toString(),
            $extension
        );

        try {
            return $disk->copy($sourcePath, $snapshotPath) ? $snapshotPath : null;
        } catch (\Throwable) {
            return null;
        }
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

    private function ensureKrtDamageVerificationIfRequired(PermohonanPengadaan $request): void
    {
        if (! $request->requiresKrtDamageVerification()) {
            return;
        }

        $hasVerifiedDamageReport = $request->laporanKerusakan()
            ->whereIn('laporan_status', [
                LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
                'Terverifikasi Rusak',
                'rusak',
            ])
            ->whereHas('verifikasiKerusakan', function (Builder $query): void {
                $query->whereIn('hasil', [
                    LaporanKerusakan::HASIL_RUSAK,
                    'Terverifikasi Rusak',
                    'terverifikasi_rusak',
                ]);
            })
            ->exists();

        if (! $hasVerifiedDamageReport) {
            throw new DomainException(
                'Permohonan penggantian barang rusak belum diverifikasi rusak oleh Unit KRT.'
            );
        }
    }

    private function queryDenganRelasi(): Builder
    {
        return PermohonanPengadaan::query()->with([
            'user',
            'detailBarangPengadaan',
            'approvalPengadaan.user',
            'laporanKerusakan.verifikasiKerusakan',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = $this->queryDenganRelasi();

        if (($filters['scope'] ?? null) === 'approval_wr2') {
            $query
                ->whereIn('permohonan_status', $this->statusVariants('menunggu_approval_wr2'))
                ->where('estimasi_anggaran', '>', PermohonanPengadaan::WR2_APPROVAL_THRESHOLD);
        }

        if (! empty($filters['q'])) {
            $search = trim((string) $filters['q']);
            $possibleId = $this->extractId($search);

            $query->where(function (Builder $query) use ($search, $possibleId): void {
                $query
                    ->where('alasan', 'like', "%{$search}%")
                    ->orWhere('unit_pemohon', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->where('email', 'like', "%{$search}%"))
                    ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                        ->where('nama_barang', 'like', "%{$search}%"));

                if ($possibleId !== null) {
                    $query->orWhere('permohonan_id', $possibleId);
                }
            });
        }

        if (! empty($filters['status'])) {
            $statuses = $this->statusVariants((string) $filters['status']);

            // Pengajuan baru (diajukan) ditampilkan sebagai "Menunggu Verifikasi"
            // dan ikut dihitung di badge Logistik, jadi filternya juga harus memuatnya.
            if (in_array('menunggu_verifikasi_biro_2', $statuses, true)) {
                $statuses = [...$statuses, ...$this->statusVariants('diajukan')];
            }

            $query->whereIn('permohonan_status', array_unique($statuses));
        }

        if (! empty($filters['unit'])) {
            $unit = trim((string) $filters['unit']);
            $query->where(function (Builder $query) use ($unit): void {
                $query
                    ->where('unit_pemohon', $unit)
                    ->orWhere(function (Builder $fallback) use ($unit): void {
                        $fallback
                            ->whereNull('unit_pemohon')
                            ->whereHas('user', fn (Builder $user) => $user->where('email', $unit));
                    });
            });
        }

        if (! empty($filters['prioritas'])) {
            $query->whereRaw('LOWER(prioritas) = ?', [$filters['prioritas']]);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{current_page: int, per_page: int, total: int, last_page: int, from: int|null, to: int|null}
     */
    private function paginationFor(array $filters): array
    {
        $page = max((int) ($filters['page'] ?? 1), 1);
        $limit = min(max((int) ($filters['limit'] ?? 10), 1), 100);
        $total = (clone $this->filteredQuery($filters))->count();
        $lastPage = max((int) ceil($total / $limit), 1);
        $currentPage = min($page, $lastPage);
        $from = $total > 0 ? (($currentPage - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($from + $limit - 1, $total) : null;

        return [
            'current_page' => $currentPage,
            'per_page' => $limit,
            'total' => $total,
            'last_page' => $lastPage,
            'from' => $from,
            'to' => $to,
        ];
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function activeSlaRequests(?string $scope = null): Collection
    {
        $statuses = collect(PermohonanPengadaan::STATUS_AKTIF_SLA)
            ->flatMap(fn (string $status): array => $this->statusVariants($status))
            ->unique()
            ->values()
            ->all();

        $query = $this->queryDenganRelasi()
            ->whereIn('permohonan_status', $statuses);

        if ($scope === 'approval_wr2') {
            $query
                ->whereIn('permohonan_status', $this->statusVariants('menunggu_approval_wr2'))
                ->where('estimasi_anggaran', '>', PermohonanPengadaan::WR2_APPROVAL_THRESHOLD);
        }

        return $query->get();
    }

    /**
     * Return the oldest requests waiting for a Head of Bureau 2 decision.
     *
     * The request status is the primary workflow guard. The approval-level
     * check also protects the panel from legacy records that still expose a
     * pending status after a Head of Bureau 2 decision was recorded.
     *
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return Collection<int, PermohonanPengadaan>
     */
    private function pendingKepalaBiro2Requests(Collection $requests): Collection
    {
        return $requests
            ->filter(function (PermohonanPengadaan $request): bool {
                if ($request->statusNormal() !== 'menunggu_approval_kepala_biro_2') {
                    return false;
                }

                return ! $request->approvalPengadaan->contains(
                    fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                        && in_array(
                            strtolower(trim((string) $approval->approval_status)),
                            self::APPROVAL_STATUSES_SUDAH_DIPUTUSKAN,
                            true
                        )
                );
            })
            ->values();
    }

    private function compareOldestRequests(PermohonanPengadaan $left, PermohonanPengadaan $right): int
    {
        $leftDate = $left->tgl_pengajuan?->getTimestamp() ?? 0;
        $rightDate = $right->tgl_pengajuan?->getTimestamp() ?? 0;

        if ($leftDate !== $rightDate) {
            return $leftDate <=> $rightDate;
        }

        return $left->permohonan_id <=> $right->permohonan_id;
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
            'unit' => $request->unit_pemohon ?: $request->user?->email ?: '—',
            'sla' => match (true) {
                $remaining < 0 => 'Terlambat '.abs($remaining).' Hari',
                $remaining === 0 => 'Jatuh Tempo Hari Ini',
                default => 'Sisa '.$remaining.' Hari',
            },
            'slaOverdue' => (bool) $sla['overdue'],
            'stage' => match ($request->statusNormal()) {
                'diajukan', 'menunggu_verifikasi_biro_2' => 'Verif. Biro 2',
                'menunggu_approval_kepala_biro_2' => 'Pending Kepala Biro 2',
                'menunggu_approval_wr2' => 'App. WR2',
                default => '—',
            },
            'sla_deadline' => $sla['deadline'],
        ];
    }
}
