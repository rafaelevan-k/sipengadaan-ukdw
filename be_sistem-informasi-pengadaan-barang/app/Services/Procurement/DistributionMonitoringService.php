<?php

namespace App\Services\Procurement;

use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Identity\UnitPemohonIdentityService;
use App\Services\Identity\UnitProcurementAccessService;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DistributionMonitoringService
{
    /**
     * @var array<string, array<int, string>>
     */
    private const STATUS_VARIANTS = [
        'menunggu_distribusi' => ['menunggu_distribusi', 'Menunggu Distribusi', 'menunggu distribusi'],
        'siap_distribusi' => ['siap_distribusi', 'Siap Distribusi', 'siap distribusi'],
        'dikirim' => ['dikirim', 'Dikirim'],
        'sedang_dalam_proses_distribusi' => [
            'sedang_dalam_proses_distribusi',
            'Sedang Dalam Proses Distribusi',
            'sedang dalam proses distribusi',
        ],
        'barang_belum_lengkap_sesuai' => [
            'barang_belum_lengkap_sesuai',
            'Barang Belum Lengkap/Sesuai',
            'barang belum lengkap/sesuai',
        ],
        'diterima_unit' => ['diterima_unit', 'Diterima Unit', 'diterima unit'],
        'tertunda' => ['tertunda', 'Tertunda'],
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'menunggu_distribusi' => 'Menunggu Distribusi',
        'siap_distribusi' => 'Siap Distribusi',
        'dikirim' => 'Dikirim',
        'sedang_dalam_proses_distribusi' => 'Sedang Dalam Proses Distribusi',
        'barang_belum_lengkap_sesuai' => 'Barang Belum Lengkap/Sesuai',
        'diterima_unit' => 'Diterima Unit',
        'tertunda' => 'Tertunda',
    ];

    private const STATUS_AKTIF = [
        'menunggu_distribusi',
        'siap_distribusi',
        'dikirim',
        'sedang_dalam_proses_distribusi',
        'barang_belum_lengkap_sesuai',
        'tertunda',
    ];

    private const STATUS_TERLIHAT_UNIT_PEMOHON = [
        'dikirim',
        'sedang_dalam_proses_distribusi',
        'barang_belum_lengkap_sesuai',
        'diterima_unit',
    ];

    private const STATUS_PEMBELIAN_SELESAI = [
        'selesai',
        'Selesai',
        'po_selesai',
        'PO Selesai',
    ];

    public function __construct(
        private readonly UnitPemohonIdentityService $identity,
        private readonly AuditLogService $auditLog,
        private readonly UnitProcurementAccessService $access,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $this->syncCompletedPurchaseDistributions();

        $authenticatedUser = auth()->user();
        $isUnitPemohon = $authenticatedUser instanceof User
            && $authenticatedUser->role?->code() === Role::UNIT_PEMOHON;
        $user = $isUnitPemohon || ($filters['scope'] ?? null) === 'saya'
            ? $this->identity->requireUnitPemohon($filters)
            : null;
        $query = $this->distributionQuery($filters, $user);
        $total = (clone $query)->count();
        $limit = min(max((int) ($filters['limit'] ?? 100), 1), 100);
        $pagination = $this->paginationFor($total, $filters, $limit);
        $rows = $query
            ->forPage($pagination['current_page'], $limit)
            ->get()
            ->map(fn (DistribusiBarang $distribution): array => $this->distributionRow($distribution, $user));

        return [
            'items' => $rows->values()->all(),
            'meta' => [
                'profile' => $user ? [
                    'user_id' => $user->user_id,
                    'name' => $user->email,
                    'unit' => $user->unit_pemohon,
                    'unit_code' => $user->unit_pemohon,
                    'role' => $user->role?->role_name,
                ] : null,
                'summary' => $this->summary($user),
                'total' => $total,
                'limit' => $limit,
                'pagination' => $pagination,
                'scope' => $user ? $this->access->scopeName($user) : 'semua',
                'statuses' => self::STATUS_LABELS,
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Confirm one distribution from the owning Unit Pemohon account.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function confirmReceipt(DistribusiBarang $distribution, array $filters = []): array
    {
        $user = $this->identity->requireUnitPemohon($filters);

        return DB::transaction(function () use ($distribution, $user): array {
            $distribution = DistribusiBarang::query()
                ->with([
                    'pembelian.supplier',
                    'pembelian.permohonanPengadaan.detailBarangPengadaan',
                ])
                ->lockForUpdate()
                ->findOrFail($distribution->distribusi_id);
            $purchase = $distribution->pembelian;
            $request = $purchase?->permohonanPengadaan;

            if ($purchase === null || $request === null
                || (int) $request->user_id !== (int) $user->user_id) {
                throw new DomainException('Distribusi tidak ditemukan untuk akun Unit Pemohon ini.');
            }

            if ($this->normalisePurchaseStatus($purchase->pembelian_status) === 'dibatalkan') {
                throw new DomainException('Distribusi dari pembelian yang dibatalkan tidak dapat dikonfirmasi.');
            }

            if ($this->normalisePurchaseStatus($purchase->pembelian_status) !== 'selesai') {
                throw new DomainException('Distribusi hanya dapat dikonfirmasi setelah PO berstatus selesai.');
            }

            $status = $this->normaliseStatus((string) $distribution->distribusi_status);

            if (! in_array($status, ['dikirim', 'sedang_dalam_proses_distribusi'], true)) {
                throw new DomainException(
                    'Distribusi hanya dapat dikonfirmasi saat berstatus Dikirim atau Sedang Dalam Proses Distribusi.'
                );
            }

            $distribution->update([
                'distribusi_status' => 'diterima_unit',
            ]);

            $request->load('pembelian.distribusiBarang');
            $this->completePurchaseAndRequest($request);

            $distributionCode = $this->distributionCode(
                $distribution->distribusi_tgl,
                $distribution->distribusi_id
            );
            $this->auditLog->record([
                'user_id' => $user->user_id,
                'actor_name' => $user->email,
                'actor_role' => $user->role?->role_name ?? 'Unit Pemohon',
                'module' => 'distribusi',
                'action' => 'receive',
                'reference' => $distributionCode,
                'description' => $distributionCode.' → '.$user->unit_pemohon.' mengonfirmasi penerimaan barang.',
                'event_key' => 'distribusi.terima.'.$distribution->distribusi_id,
            ]);

            $distribution->load([
                'pembelian.supplier',
                'pembelian.permohonanPengadaan.detailBarangPengadaan',
            ]);

            return $this->distributionRow($distribution, $user);
        });
    }

    /**
     * @return array<string, int>
     */
    private function summary(?User $user = null): array
    {
        $query = DistribusiBarang::query()
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_SELESAI));

        if ($user !== null) {
            $query->whereHas('pembelian.permohonanPengadaan', fn (Builder $request): Builder => $this->access->constrain($request, $user));
            $query->whereIn(
                'distribusi_status',
                $this->statusVariants(self::STATUS_TERLIHAT_UNIT_PEMOHON)
            );
        }

        $counts = $query->pluck('distribusi_status')
            ->map(fn (mixed $status): string => $this->normaliseStatus((string) $status))
            ->countBy();

        $summary = [];

        foreach (array_keys(self::STATUS_LABELS) as $status) {
            $summary[$status] = (int) $counts->get($status, 0);
        }

        $summary['aktif'] = collect(self::STATUS_AKTIF)
            ->sum(fn (string $status): int => $summary[$status]);
        $summary['total'] = array_sum(
            array_map(fn (string $status): int => $summary[$status], array_keys(self::STATUS_LABELS))
        );

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function distributionQuery(array $filters, ?User $user = null): Builder
    {
        $sortDirection = ($filters['sort'] ?? 'terbaru') === 'terlama' ? 'asc' : 'desc';
        $query = DistribusiBarang::query()
            ->with([
                'pembelian.supplier',
                'pembelian.permohonanPengadaan.detailBarangPengadaan',
            ])
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_SELESAI))
            ->orderBy('distribusi_tgl', $sortDirection)
            ->orderBy('distribusi_id', $sortDirection);

        if ($user !== null) {
            $query->whereHas('pembelian.permohonanPengadaan', fn (Builder $request): Builder => $this->access->constrain($request, $user));
            $query->whereIn(
                'distribusi_status',
                $this->statusVariants(self::STATUS_TERLIHAT_UNIT_PEMOHON)
            );
        }

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if ($status === 'aktif') {
                $query->whereIn('distribusi_status', $this->statusVariants(self::STATUS_AKTIF));
            } elseif (array_key_exists($status, self::STATUS_VARIANTS)) {
                $query->whereIn('distribusi_status', $this->statusVariants([$status]));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $this->applySearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function distributionRow(DistribusiBarang $distribution, ?User $viewer = null): array
    {
        $purchase = $distribution->pembelian;
        $request = $purchase?->permohonanPengadaan;
        $detail = $request?->detailBarangPengadaan->first();
        $status = $this->normaliseStatus((string) $distribution->distribusi_status);
        $date = $distribution->distribusi_tgl;

        return [
            'distribusi_id' => $distribution->distribusi_id,
            'pembelian_id' => $purchase?->pembelian_id,
            'permohonan_id' => $request?->permohonan_id,
            'id' => $this->distributionCode($date, $distribution->distribusi_id),
            'pembelian_code' => $purchase
                ? $this->purchaseCode($purchase->tgl_pesan, $purchase->pembelian_id)
                : null,
            'permohonan_code' => $request?->kodePermohonan(),
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'daftar_barang' => $request?->detailBarangPengadaan
                ->map(fn ($item): array => [
                    'detail_id' => $item->detail_id,
                    'nama_barang' => $item->nama_barang,
                    'jumlah' => $item->detail_jumlah,
                    'satuan' => $item->satuan ?: $item->unit_desc ?: 'unit',
                    'spesifikasi' => $item->spesifikasi,
                ])->values()->all() ?? [],
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'jumlah' => $detail?->detail_jumlah,
            'unit' => $distribution->penerima,
            'penerima' => $distribution->penerima,
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'status' => self::STATUS_LABELS[$status]
                ?? ucfirst(str_replace('_', ' ', $status)),
            'statusCode' => $status,
            'active' => in_array($status, self::STATUS_AKTIF, true),
            'can_confirm_receipt' => $viewer !== null
                && (int) $request?->user_id === (int) $viewer->user_id
                && in_array($status, ['dikirim', 'sedang_dalam_proses_distribusi'], true)
                && $this->normalisePurchaseStatus($purchase?->pembelian_status) === 'selesai',
            'can_update_status' => in_array(
                $status,
                ['siap_distribusi', 'barang_belum_lengkap_sesuai'],
                true
            )
                && $this->normalisePurchaseStatus($purchase?->pembelian_status) === 'selesai',
            'supplier_id' => $purchase?->supplier_id,
            'supplier_code' => $purchase?->supplier?->kodeSupplier(),
            'supplier' => $purchase?->supplier?->supplier_name ?? '—',
            'unit_pemohon' => $request?->unit_pemohon,
            'pembelian_status' => $purchase?->pembelian_status,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $distributionId = $this->extractId($search, 'DST');
        $purchaseId = $this->extractId($search, 'PBL');
        $requestId = $this->extractId($search, 'PRM');
        $status = $this->normaliseStatus($search);

        $query->where(function (Builder $distribution) use (
            $search,
            $distributionId,
            $purchaseId,
            $requestId,
            $status
        ): void {
            $distribution
                ->where('penerima', 'like', "%{$search}%");

            if (array_key_exists($status, self::STATUS_VARIANTS)) {
                $distribution->orWhereIn('distribusi_status', $this->statusVariants([$status]));
            }

            if ($distributionId !== null) {
                $distribution->orWhere('distribusi_id', $distributionId);
            }

            $distribution->orWhereHas('pembelian', function (Builder $purchase) use (
                $search,
                $purchaseId,
                $requestId
            ): void {
                $purchase->where(function (Builder $purchase) use ($search, $purchaseId, $requestId): void {
                    $purchase
                        ->whereHas('supplier', fn (Builder $supplier): Builder => $supplier
                            ->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('permohonanPengadaan', function (Builder $request) use (
                            $search,
                            $requestId
                        ): void {
                            $request
                                ->where('unit_pemohon', 'like', "%{$search}%")
                                ->orWhere('alasan', 'like', "%{$search}%")
                                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                                    ->where('nama_barang', 'like', "%{$search}%"));

                            if ($requestId !== null) {
                                $request->orWhere('permohonan_id', $requestId);
                            }
                        });

                    if ($purchaseId !== null) {
                        $purchase->orWhere('pembelian_id', $purchaseId);
                    }
                });
            });
        });
    }

    private function normaliseStatus(string $status): string
    {
        $normalised = strtolower(trim($status));

        return match ($normalised) {
            'menunggu distribusi', 'menunggu_distribusi' => 'menunggu_distribusi',
            'siap distribusi', 'siap_distribusi' => 'siap_distribusi',
            'dikirim' => 'dikirim',
            'sedang dalam proses distribusi', 'sedang_dalam_proses_distribusi' => 'sedang_dalam_proses_distribusi',
            'barang belum lengkap/sesuai', 'barang_belum_lengkap_sesuai' => 'barang_belum_lengkap_sesuai',
            'diterima unit', 'diterima_unit' => 'diterima_unit',
            'tertunda' => 'tertunda',
            'aktif' => 'aktif',
            default => str_replace(' ', '_', $normalised),
        };
    }

    private function normalisePurchaseStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'menunggu supplier', 'menunggu_supplier' => 'menunggu_supplier',
            'dipesan' => 'dipesan',
            'diproses' => 'diproses',
            'barang diterima', 'barang_diterima' => 'barang_diterima',
            'selesai', 'po selesai', 'po_selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => strtolower(str_replace(' ', '_', trim((string) $status))),
        };
    }

    /**
     * Create the first distribution record when a purchase is completed.
     * The purchase row is locked so repeated updates or page loads cannot
     * create duplicate automatic distribution records for the same purchase.
     */
    public function ensureCompletedPurchaseDistribution(
        Pembelian $purchase,
        bool $recordAudit = false,
    ): ?DistribusiBarang {
        return DB::transaction(function () use ($purchase, $recordAudit): ?DistribusiBarang {
            $lockedPurchase = Pembelian::query()
                ->with('permohonanPengadaan')
                ->lockForUpdate()
                ->findOrFail($purchase->pembelian_id);

            if ($this->normalisePurchaseStatus($lockedPurchase->pembelian_status) !== 'selesai') {
                return null;
            }

            $request = $lockedPurchase->permohonanPengadaan;
            $recipient = trim((string) $request?->unit_pemohon);

            if ($request === null || $recipient === '') {
                return null;
            }

            $distribution = $lockedPurchase->distribusiBarang()
                ->orderBy('distribusi_id')
                ->first();

            if ($distribution !== null) {
                if ($this->normaliseStatus((string) $distribution->distribusi_status) === 'menunggu_distribusi') {
                    $distribution->update(['distribusi_status' => 'siap_distribusi']);
                }

                return $distribution;
            }

            $distribution = $lockedPurchase->distribusiBarang()->create([
                'distribusi_tgl' => now()->toDateString(),
                'penerima' => $recipient,
                'distribusi_status' => 'siap_distribusi',
            ]);

            if ($recordAudit) {
                $reference = $this->distributionCode(
                    $distribution->distribusi_tgl,
                    $distribution->distribusi_id
                );
                $this->auditLog->record([
                    'module' => 'distribusi',
                    'action' => 'create',
                    'action_label' => 'membuat distribusi otomatis',
                    'reference' => $reference,
                    'description' => $reference.' -> PO selesai dan siap didistribusikan.',
                    'event_key' => 'distribusi.auto.selesai.'.$distribution->distribusi_id,
                ]);
            }

            return $distribution;
        });
    }

    /**
     * Backfill completed purchases that were created before the automatic
     * distribution hook was enabled.
     */
    private function syncCompletedPurchaseDistributions(): void
    {
        Pembelian::query()
            ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_SELESAI)
            ->whereDoesntHave('distribusiBarang')
            ->get(['pembelian_id'])
            ->each(fn (Pembelian $purchase): ?DistribusiBarang => $this->ensureCompletedPurchaseDistribution($purchase));
    }

    /**
     * Update a completed purchase distribution status from the warehouse queue.
     * Unit Pemohon visibility is intentionally tied to this transition.
     *
     * @return array<string, mixed>
     */
    public function updateStatus(DistribusiBarang $distribution, string $status): array
    {
        $targetStatus = $this->normaliseStatus($status);

        $allowedNextStatuses = [
            'sedang_dalam_proses_distribusi',
            'barang_belum_lengkap_sesuai',
        ];

        if (! in_array($targetStatus, $allowedNextStatuses, true)) {
            throw new DomainException('Status distribusi yang dipilih tidak valid.');
        }

        $updated = DB::transaction(function () use ($distribution, $targetStatus): DistribusiBarang {
            $lockedDistribution = DistribusiBarang::query()
                ->with([
                    'pembelian.supplier',
                    'pembelian.permohonanPengadaan.detailBarangPengadaan',
                ])
                ->lockForUpdate()
                ->findOrFail($distribution->distribusi_id);
            $purchase = $lockedDistribution->pembelian;

            if ($purchase === null
                || $this->normalisePurchaseStatus($purchase->pembelian_status) !== 'selesai') {
                throw new DomainException('Distribusi hanya dapat diproses setelah PO berstatus selesai.');
            }

            $currentStatus = $this->normaliseStatus((string) $lockedDistribution->distribusi_status);

            if ($currentStatus === $targetStatus) {
                return $lockedDistribution;
            }

            if (! in_array(
                $currentStatus,
                ['siap_distribusi', 'barang_belum_lengkap_sesuai'],
                true
            )) {
                throw new DomainException(
                    'Status hanya dapat diubah dari Siap Distribusi atau Barang Belum Lengkap/Sesuai.'
                );
            }

            $lockedDistribution->update([
                'distribusi_status' => $targetStatus,
            ]);

            $actor = auth()->user();
            $reference = $this->distributionCode(
                $lockedDistribution->distribusi_tgl,
                $lockedDistribution->distribusi_id
            );
            $statusLabel = self::STATUS_LABELS[$targetStatus];
            $isIncomplete = $targetStatus === 'barang_belum_lengkap_sesuai';
            $this->auditLog->record([
                'user_id' => $actor?->user_id,
                'actor_name' => $actor?->email ?? 'Biro 2',
                'actor_role' => $actor?->role?->role_name ?? 'Biro 2',
                'module' => 'distribusi',
                'action' => $isIncomplete ? 'mark_incomplete' : 'process',
                'action_label' => $isIncomplete
                    ? 'menandai barang belum lengkap/sesuai'
                    : 'memulai proses distribusi',
                'reference' => $reference,
                'description' => $reference.' -> status diubah menjadi '.$statusLabel.'.',
                'event_key' => 'distribusi.status.'.$lockedDistribution->distribusi_id.'.'.$targetStatus,
            ]);

            return $lockedDistribution->refresh()->load([
                'pembelian.supplier',
                'pembelian.permohonanPengadaan.detailBarangPengadaan',
            ]);
        });

        return $this->distributionRow($updated);
    }

    private function completePurchaseAndRequest(PermohonanPengadaan $request): void
    {
        $activePurchases = $request->pembelian
            ->filter(fn ($purchase): bool => $this->normalisePurchaseStatus($purchase->pembelian_status) !== 'dibatalkan')
            ->values();

        foreach ($activePurchases as $purchase) {
            $distributions = $purchase->distribusiBarang;

            if ($distributions->isNotEmpty()
                && $distributions->every(fn (DistribusiBarang $item): bool => $this->normaliseStatus((string) $item->distribusi_status) === 'diterima_unit')) {
                $purchase->update(['pembelian_status' => 'selesai']);
            }
        }

        if ($activePurchases->isEmpty()
            || in_array($request->statusNormal(), ['ditolak', 'dibatalkan'], true)) {
            return;
        }

        $allReceived = $activePurchases->every(function ($purchase): bool {
            $distributions = $purchase->distribusiBarang;

            return $distributions->isNotEmpty()
                && $distributions->every(fn (DistribusiBarang $item): bool => $this->normaliseStatus((string) $item->distribusi_status) === 'diterima_unit');
        });

        if ($allReceived && $request->statusNormal() !== 'selesai') {
            $request->update(['permohonan_status' => 'selesai']);
        }
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array<int, string>
     */
    private function statusVariants(array $statuses): array
    {
        return collect($statuses)
            ->flatMap(fn (string $status): array => self::STATUS_VARIANTS[$status] ?? [$status])
            ->unique()
            ->values()
            ->all();
    }

    private function distributionCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('DST-%s-%03d', $date?->format('Y') ?? now()->format('Y'), $id);
    }

    private function purchaseCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('PBL-%s-%04d', $date?->format('Y') ?? now()->format('Y'), $id);
    }

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/^'.preg_quote($prefix, '/').'\-\d{4}\-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{current_page: int, per_page: int, total: int, last_page: int, from: int|null, to: int|null}
     */
    private function paginationFor(int $total, array $filters, int $limit): array
    {
        $page = max((int) ($filters['page'] ?? 1), 1);
        $lastPage = max((int) ceil($total / $limit), 1);
        $currentPage = min($page, $lastPage);
        $from = $total > 0 ? (($currentPage - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($currentPage * $limit, $total) : null;

        return [
            'current_page' => $currentPage,
            'per_page' => $limit,
            'total' => $total,
            'last_page' => $lastPage,
            'from' => $from,
            'to' => $to,
        ];
    }
}
