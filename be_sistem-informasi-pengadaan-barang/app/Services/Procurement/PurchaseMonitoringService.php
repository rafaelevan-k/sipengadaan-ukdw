<?php

namespace App\Services\Procurement;

use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PurchaseMonitoringService
{
    private const STATUS_VARIANTS = [
        'menunggu_supplier' => ['menunggu_supplier', 'Menunggu Supplier'],
        'dipesan' => ['dipesan', 'Dipesan'],
        'diproses' => ['diproses', 'Diproses'],
        'barang_diterima' => ['barang_diterima', 'Barang Diterima'],
        'selesai' => ['selesai', 'Selesai'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
    ];

    private const STATUS_BERJALAN = [
        'dipesan',
        'Dipesan',
        'diproses',
        'Diproses',
        'barang_diterima',
        'Barang Diterima',
    ];

    private const STATUS_SELESAI = ['selesai', 'Selesai'];

    private const STATUS_DIBATALKAN = ['dibatalkan', 'Dibatalkan'];

    private const REQUEST_STATUS_APPROVED = [
        'disetujui',
        'Disetujui',
        'diproses_pembelian',
        'Diproses Pembelian',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $forInvoice = filter_var($filters['for_invoice'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $rows = $forInvoice ? $this->invoiceRows($filters) : $this->rows($filters);
        $limit = (int) ($filters['limit'] ?? 100);

        return [
            'items' => array_slice($rows, 0, $limit),
            'meta' => [
                'summary' => $this->summary(),
                'total' => count($rows),
                'limit' => $limit,
                'mode' => $forInvoice ? 'invoice_options' : 'monitoring',
                'statuses' => [
                    'menunggu_supplier' => 'Supplier Belum Dipilih',
                    'dipesan' => 'Berjalan',
                    'diproses' => 'Berjalan',
                    'barang_diterima' => 'Berjalan',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Return only concrete purchases whose request has passed the approval
     * stage and can therefore be selected as an invoice source.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function invoiceRows(array $filters): array
    {
        return $this->purchaseQuery($filters, true)
            ->orderByDesc('tgl_pesan')
            ->orderByDesc('pembelian_id')
            ->get()
            ->map(fn (Pembelian $purchase): array => $this->purchaseRow($purchase))
            ->map(fn (array $row): array => array_diff_key($row, ['_sort_date' => true, '_sort_id' => true]))
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        $waitingSupplierRequests = PermohonanPengadaan::query()
            ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED)
            ->whereDoesntHave('pembelian')
            ->count();
        $waitingSupplierPurchases = Pembelian::query()
            ->whereIn('pembelian_status', $this->statusVariants(['menunggu_supplier']))
            ->count();

        return [
            'supplier_belum_dipilih' => $waitingSupplierRequests + $waitingSupplierPurchases,
            'po_belum_dibuat' => $waitingSupplierRequests + $waitingSupplierPurchases,
            'pembelian_berjalan' => Pembelian::query()
                ->whereIn('pembelian_status', self::STATUS_BERJALAN)
                ->count(),
            'pembelian_selesai' => Pembelian::query()
                ->whereIn('pembelian_status', self::STATUS_SELESAI)
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $filters): array
    {
        $rows = $this->actualPurchaseRows($filters)
            ->concat($this->waitingSupplierRows($filters))
            ->all();

        usort($rows, function (array $left, array $right): int {
            $dateComparison = strcmp($right['_sort_date'], $left['_sort_date']);

            return $dateComparison !== 0
                ? $dateComparison
                : $right['_sort_id'] <=> $left['_sort_id'];
        });

        return array_map(
            fn (array $row): array => array_diff_key($row, ['_sort_date' => true, '_sort_id' => true]),
            $rows
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function actualPurchaseRows(array $filters): Collection
    {
        return $this->purchaseQuery($filters)
            ->get()
            ->map(fn (Pembelian $purchase): array => $this->purchaseRow($purchase));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function waitingSupplierRows(array $filters): Collection
    {
        if (! empty($filters['supplier_id'])) {
            return collect();
        }

        $query = PermohonanPengadaan::query()
            ->with(['user', 'detailBarangPengadaan'])
            ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED)
            ->whereDoesntHave('pembelian');

        $this->applySearchToRequestQuery($query, $filters['q'] ?? null);

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if (! in_array($status, ['menunggu_supplier', 'disetujui', 'diproses_pembelian'], true)) {
                return collect();
            }

            if (in_array($status, ['disetujui', 'diproses_pembelian'], true)) {
                $query->whereIn(
                    'permohonan_status',
                    $status === 'disetujui'
                        ? ['disetujui', 'Disetujui']
                        : ['diproses_pembelian', 'Diproses Pembelian']
                );
            }
        }

        return $query
            ->get()
            ->map(fn (PermohonanPengadaan $request): array => $this->waitingSupplierRow($request));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function purchaseQuery(array $filters, bool $approvedRequestOnly = false): Builder
    {
        $query = Pembelian::query()
            ->with(['supplier', 'permohonanPengadaan.detailBarangPengadaan'])
            ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN);

        if ($approvedRequestOnly) {
            $query->whereHas('permohonanPengadaan', fn (Builder $request): Builder => $request
                ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED));
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', (int) $filters['supplier_id']);
        }

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if ($status === 'berjalan') {
                $query->whereIn('pembelian_status', self::STATUS_BERJALAN);
            } elseif (array_key_exists($status, self::STATUS_VARIANTS)) {
                $query->whereIn('pembelian_status', $this->statusVariants([$status]));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $this->applySearchToPurchaseQuery($query, $filters['q'] ?? null);

        return $query;
    }

    private function purchaseRow(Pembelian $purchase): array
    {
        $request = $purchase->permohonanPengadaan;
        $status = $this->normaliseStatus((string) $purchase->pembelian_status);
        $waitingSupplier = $status === 'menunggu_supplier';
        $detail = $request?->detailBarangPengadaan->first();
        $date = $purchase->tgl_pesan;

        return [
            'pembelian_id' => $purchase->pembelian_id,
            'permohonan_id' => $purchase->permohonan_id,
            'id' => $this->purchaseCode($date, $purchase->pembelian_id),
            'supplier_id' => $waitingSupplier ? null : $purchase->supplier_id,
            'supplier_code' => $waitingSupplier ? null : $purchase->supplier?->kodeSupplier(),
            'supplier' => $waitingSupplier ? '—' : ($purchase->supplier?->supplier_name ?? '—'),
            'supplierType' => $waitingSupplier
                ? 'Belum ditentukan'
                : ($purchase->supplier?->jenis_barang ?? 'Lainnya'),
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'statusPembelian' => $this->statusLabel($status),
            'statusPembelianCode' => $status,
            'statusPO' => $this->poStatusLabel($status),
            'statusPOCode' => $this->poStatusCode($status),
            'source' => 'pembelian',
            '_sort_date' => $date?->toDateString() ?? '',
            '_sort_id' => $purchase->pembelian_id,
        ];
    }

    private function waitingSupplierRow(PermohonanPengadaan $request): array
    {
        $detail = $request->detailBarangPengadaan->first();
        $date = $request->tgl_pengajuan;

        return [
            'pembelian_id' => null,
            'permohonan_id' => $request->permohonan_id,
            'id' => $this->purchaseCode($date, $request->permohonan_id),
            'supplier_id' => null,
            'supplier_code' => null,
            'supplier' => '—',
            'supplierType' => 'Belum ditentukan',
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'statusPembelian' => 'Supplier Belum Dipilih',
            'statusPembelianCode' => 'menunggu_supplier',
            'statusPO' => 'Belum Dibuat',
            'statusPOCode' => 'belum_dibuat',
            'source' => 'permohonan',
            '_sort_date' => $date?->toDateString() ?? '',
            '_sort_id' => $request->permohonan_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySearchToPurchaseQuery(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $possibleId = $this->extractId($search, 'PBL');

        $query->where(function (Builder $query) use ($search, $possibleId): void {
            $query
                ->whereHas('supplier', fn (Builder $supplier) => $supplier
                    ->where('supplier_name', 'like', "%{$search}%"))
                ->orWhereHas('permohonanPengadaan', function (Builder $request) use ($search): void {
                    $request
                        ->where('unit_pemohon', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                            ->where('nama_barang', 'like', "%{$search}%"));
                });

            if ($possibleId !== null) {
                $query->orWhere('pembelian_id', $possibleId);
            }
        });
    }

    private function applySearchToRequestQuery(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $possibleId = $this->extractId($search, 'PBL');

        $query->where(function (Builder $query) use ($search, $possibleId): void {
            $query
                ->where('unit_pemohon', 'like', "%{$search}%")
                ->orWhere('alasan', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('user_name', 'like', "%{$search}%"))
                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                    ->where('nama_barang', 'like', "%{$search}%"));

            if ($possibleId !== null) {
                $query->orWhere('permohonan_id', $possibleId);
            }
        });
    }

    private function normaliseStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'supplier belum dipilih', 'menunggu supplier', 'menunggu_supplier' => 'menunggu_supplier',
            'berjalan' => 'berjalan',
            'dipesan' => 'dipesan',
            'diproses' => 'diproses',
            'barang diterima', 'barang_diterima' => 'barang_diterima',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            'disetujui' => 'disetujui',
            'diproses pembelian', 'diproses_pembelian' => 'diproses_pembelian',
            default => str_replace(' ', '_', strtolower(trim($status))),
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'Supplier Belum Dipilih',
            'dipesan', 'diproses', 'barang_diterima' => 'Berjalan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function poStatusLabel(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'Belum Dibuat',
            'dipesan', 'diproses', 'barang_diterima' => 'PO Diterbitkan',
            'selesai' => 'PO Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => 'Belum Ditentukan',
        };
    }

    private function poStatusCode(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'belum_dibuat',
            'dipesan', 'diproses', 'barang_diterima' => 'diterbitkan',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => 'belum_ditentukan',
        };
    }

    private function purchaseCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('PBL-%s-%04d', $date?->format('Y') ?? now()->format('Y'), $id);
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

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/(?:'.preg_quote($prefix, '/').'\-\d{4}\-)?(\d+)$/i', $search, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }
}
