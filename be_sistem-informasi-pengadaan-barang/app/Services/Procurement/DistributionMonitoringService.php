<?php

namespace App\Services\Procurement;

use App\Models\DistribusiBarang;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Identity\UnitPemohonIdentityService;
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
        'diterima_unit' => 'Diterima Unit',
        'tertunda' => 'Tertunda',
    ];

    private const STATUS_AKTIF = [
        'menunggu_distribusi',
        'siap_distribusi',
        'dikirim',
        'tertunda',
    ];

    private const STATUS_PEMBELIAN_DIBATALKAN = ['dibatalkan', 'Dibatalkan'];

    public function __construct(
        private readonly UnitPemohonIdentityService $identity,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $authenticatedUser = auth()->user();
        $isUnitPemohon = $authenticatedUser instanceof User
            && $authenticatedUser->role?->code() === Role::UNIT_PEMOHON;
        $user = $isUnitPemohon || ($filters['scope'] ?? null) === 'saya'
            ? $this->identity->requireUnitPemohon($filters)
            : null;
        $rows = $this->distributionQuery($filters, $user)
            ->get()
            ->map(fn (DistribusiBarang $distribution): array => $this->distributionRow($distribution));
        $limit = (int) ($filters['limit'] ?? 100);

        return [
            'items' => $rows->slice(0, $limit)->values()->all(),
            'meta' => [
                'profile' => $user ? [
                    'user_id' => $user->user_id,
                    'name' => $user->user_name,
                    'unit' => $user->unit_pemohon,
                    'unit_code' => $user->unit_pemohon,
                    'role' => $user->role?->role_name,
                ] : null,
                'summary' => $this->summary($user),
                'total' => $rows->count(),
                'limit' => $limit,
                'scope' => $user ? 'saya' : 'semua',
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

            $status = $this->normaliseStatus((string) $distribution->distribusi_status);

            if (! in_array($status, ['siap_distribusi', 'dikirim'], true)) {
                throw new DomainException('Distribusi hanya dapat dikonfirmasi saat berstatus Siap Distribusi atau Dikirim.');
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
                'actor_name' => $user->user_name,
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

            return $this->distributionRow($distribution);
        });
    }

    /**
     * @return array<string, int>
     */
    private function summary(?User $user = null): array
    {
        $query = DistribusiBarang::query()
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereNotIn('pembelian_status', self::STATUS_PEMBELIAN_DIBATALKAN));

        if ($user !== null) {
            $query->whereHas('pembelian.permohonanPengadaan', fn (Builder $request): Builder => $request
                ->where('user_id', $user->user_id));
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
        $query = DistribusiBarang::query()
            ->with([
                'pembelian.supplier',
                'pembelian.permohonanPengadaan.detailBarangPengadaan',
            ])
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereNotIn('pembelian_status', self::STATUS_PEMBELIAN_DIBATALKAN))
            ->orderByDesc('distribusi_tgl')
            ->orderByDesc('distribusi_id');

        if ($user !== null) {
            $query->whereHas('pembelian.permohonanPengadaan', fn (Builder $request): Builder => $request
                ->where('user_id', $user->user_id));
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
    private function distributionRow(DistribusiBarang $distribution): array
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
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => strtolower(str_replace(' ', '_', trim((string) $status))),
        };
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
}
