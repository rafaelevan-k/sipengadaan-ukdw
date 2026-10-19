<?php

namespace App\Services\Procurement;

use App\Models\AnggaranUnit;
use App\Models\ApprovalPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProcurementReportService
{
    private const DEFAULT_PER_PAGE = 5;

    /**
     * @var array<string, string>
     */
    private const ANALYTICS_CATEGORY_LABELS = [
        'peralatan' => 'Peralatan',
        'perabotan' => 'Perabotan',
        'alat_tulis_kantor' => 'Alat Tulis Kantor',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    /**
     * @var array<string, string>
     */
    private const CSV_COLUMN_LABELS = [
        'id' => 'ID Pengadaan',
        'unit' => 'Unit Pemohon',
        'barang' => 'Barang',
        'jumlah' => 'Jumlah',
        'tanggal_pengajuan' => 'Tanggal Pengajuan',
        'supplier' => 'Supplier',
        'kategori' => 'Kategori Barang',
        'anggaran' => 'Anggaran (Rp)',
        'total_realisasi' => 'Total Realisasi (Rp)',
        'status' => 'Status',
        'tanggal_selesai' => 'Tanggal Selesai',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function laporan(array $filters = []): array
    {
        $year = (int) ($filters['tahun'] ?? now()->year);
        $page = max((int) ($filters['page'] ?? 1), 1);
        $perPage = min(max((int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE), 1), 100);
        $unitBudgetData = $this->unitBudgetData($year);
        /** @var array<string, string> $unitLabels */
        $unitLabels = $unitBudgetData['labels'] ?? [];

        $rows = $this->requestsForYear($year, $filters['q'] ?? null)
            ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters, $unitLabels))
            // Daftar laporan terperinci hanya berisi hasil akhir pengadaan.
            ->filter(fn (array $row): bool => $this->isFinalDetailedReport($row))
            ->values();

        $analyticsRows = $this->requestsForYear($year)
            ->merge($this->requestsForYear($year - 1))
            ->values();

        $selectedRows = $analyticsRows
            ->filter(fn (array $row): bool => $row['tahun'] === $year)
            ->values();
        $previousRows = $analyticsRows
            ->filter(fn (array $row): bool => $row['tahun'] === $year - 1)
            ->values();
        $purchaseOrderRows = $selectedRows
            ->filter(fn (array $row): bool => $row['pembelian_id'] !== null)
            ->values();

        $selectedMetrics = $this->metrics($selectedRows);
        $previousMetrics = $this->metrics($previousRows);
        $periodYears = $this->budgetPeriodYears();
        $total = $rows->count();
        $lastPage = max((int) ceil($total / $perPage), 1);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => $rows->forPage($page, $perPage)->values()->all(),
            'meta' => [
                'summary' => [
                    ...$selectedMetrics,
                    'periode' => $year,
                ],
                'analytics' => [
                    'cards' => $this->cards($selectedMetrics, $previousMetrics),
                    'top_units' => $this->topUnits($purchaseOrderRows, $unitBudgetData),
                    'units' => $this->units($purchaseOrderRows, null, $unitBudgetData),
                    'categories' => $this->categories($purchaseOrderRows),
                    'total_items' => (int) $purchaseOrderRows->sum('qty_value'),
                    'total_records' => $purchaseOrderRows->count(),
                    'period_trend' => $this->periodTrend($periodYears, [], $unitLabels),
                    'period' => $year,
                    'previous_period' => $year - 1,
                ],
                'filters' => [
                    'years' => $this->availableYears(),
                    'units' => $this->availableUnits($year, $unitBudgetData),
                    'categories' => $this->availableCategories(),
                    'suppliers' => $this->availableSuppliers($year),
                    'statuses' => collect(self::STATUS_LABELS)
                        ->map(fn (string $label, string $value): array => [
                            'value' => $value,
                            'label' => $label,
                        ])
                        ->values()
                        ->all(),
                ],
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'from' => $total > 0 ? $offset + 1 : null,
                    'to' => $total > 0 ? min($offset + $perPage, $total) : null,
                ],
                'query' => [
                    'q' => (string) ($filters['q'] ?? ''),
                    'tahun' => $year,
                    'unit' => (string) ($filters['unit'] ?? ''),
                    'kategori' => (string) ($filters['kategori'] ?? ''),
                    'supplier_id' => isset($filters['supplier_id'])
                        ? (int) $filters['supplier_id']
                        : null,
                    'status' => (string) ($filters['status'] ?? ''),
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Item-level recap from the same completed-report scope as laporan().
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function rekapitulasi(array $filters = []): array
    {
        $year = (int) ($filters['tahun'] ?? now()->year);
        $rows = $this->baseQuery()->whereYear('tgl_pengajuan', $year)
            ->whereIn('permohonan_status', ['selesai', 'Selesai'])->get()
            ->flatMap(function (PermohonanPengadaan $request): Collection {
                $report = $this->row($request);
                if ($report['status_code'] !== 'selesai' || ! $this->isFinalDetailedReport($report)) {
                    return collect();
                }

                return $request->detailBarangPengadaan->map(function ($detail) use ($report): array {
                    $category = $detail->kategori_barang;

                    return [
                        'detail_id' => $detail->detail_id,
                        'permohonan_id' => $report['permohonan_id'],
                        'id' => $report['id'],
                        'nama_barang' => $detail->nama_barang,
                        'spesifikasi' => $detail->spesifikasi,
                        'unit_pemohon' => $report['unit'],
                        'harga_satuan' => (int) $detail->harga_satuan,
                        'harga_total' => (int) $detail->harga_satuan * (int) $detail->detail_jumlah,
                        'qty' => (int) $detail->detail_jumlah,
                        'satuan' => $detail->satuan ?: 'Unit',
                        'nama_supplier' => $report['supplier'],
                        'supplier_id' => $report['supplier_id'],
                        'kategori_barang' => $category,
                        'kategori_label' => self::ANALYTICS_CATEGORY_LABELS[$category] ?? ($category ?: 'Belum tercatat'),
                        'status_code' => 'selesai',
                    ];
                });
            })->values();

        $units = $rows->pluck('unit_pemohon')->filter()->unique()->sort()->values()
            ->map(fn (string $unit): array => ['value' => $unit, 'label' => $unit])->all();
        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $rows = $rows->filter(function (array $row) use ($filters, $search): bool {
            return (empty($filters['unit']) || $row['unit_pemohon'] === $filters['unit'])
                && (empty($filters['kategori']) || $row['kategori_barang'] === $filters['kategori'])
                && ($search === '' || str_contains(mb_strtolower(implode(' ', [
                    $row['id'], $row['nama_barang'], $row['spesifikasi'], $row['nama_supplier'], $row['unit_pemohon'],
                ])), $search));
        })->values();
        $total = $rows->count();
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 1), 100);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max((int) ($filters['page'] ?? 1), 1), $lastPage);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => $rows->slice($offset, $perPage)->values()->all(),
            'meta' => [
                'pagination' => [
                    'current_page' => $page, 'per_page' => $perPage, 'total' => $total,
                    'last_page' => $lastPage, 'from' => $total ? $offset + 1 : null,
                    'to' => $total ? min($offset + $perPage, $total) : null,
                ],
                'filters' => ['years' => $this->availableYears(), 'units' => $units],
                'query' => [
                    'tahun' => $year, 'q' => $filters['q'] ?? '', 'unit' => $filters['unit'] ?? '',
                    'kategori' => $filters['kategori'] ?? '', 'status' => 'selesai',
                ],
            ],
        ];
    }

    /**
     * Menghasilkan CSV untuk seluruh data pada cakupan ekspor tanpa batas pagination.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): string
    {
        $year = (int) ($filters['tahun'] ?? now()->year);
        $unitBudgetData = $this->unitBudgetData($year);
        /** @var array<string, string> $unitLabels */
        $unitLabels = $unitBudgetData['labels'] ?? [];
        $rows = $this->requestsForYear($year, $filters['q'] ?? null)
            ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters, $unitLabels))
            ->values();
        $columns = $this->exportColumns($filters);
        $columnKeys = array_keys($columns);

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return '';
        }

        try {
            // BOM dan deklarasi pemisah membuat Excel membuka CSV sebagai tabel
            // dengan setiap field berada pada kolomnya masing-masing.
            fwrite($stream, "\xEF\xBB\xBF");
            fwrite($stream, "sep=;\r\n");
            fputcsv($stream, array_values($columns), ';', '"', '', "\r\n");

            $rows->each(function (array $row) use ($stream, $columnKeys): void {
                fputcsv($stream, $this->exportRow($row, $columnKeys), ';', '"', '', "\r\n");
            });

            rewind($stream);

            return (string) stream_get_contents($stream);
        } finally {
            fclose($stream);
        }
    }

    /**
     * Menyesuaikan kolom CSV dengan filter yang dipilih pengguna. Saat hanya
     * cakupan Unit atau Kategori yang diaktifkan, kolom dimensi lain tidak
     * disertakan. Tanpa cakupan khusus, arsip lengkap tetap memuat keduanya.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, string>
     */
    private function exportColumns(array $filters): array
    {
        $hasUnitScope = ! empty($filters['filter_unit']) || ! empty($filters['unit']);
        $hasCategoryScope = ! empty($filters['filter_kategori']) || ! empty($filters['kategori']);
        $columns = self::CSV_COLUMN_LABELS;

        if ($hasUnitScope || $hasCategoryScope) {
            if (! $hasUnitScope) {
                unset($columns['unit']);
            }

            if (! $hasCategoryScope) {
                unset($columns['kategori']);
            }
        }

        return $columns;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $columnKeys
     * @return array<int, string|int|float>
     */
    private function exportRow(array $row, array $columnKeys): array
    {
        $values = [
            'id' => $this->csvCell($row['id'] ?? ''),
            'unit' => $this->csvCell($row['unit'] ?? ''),
            'barang' => $this->csvCell($row['barang'] ?? ''),
            'jumlah' => (int) ($row['qty_value'] ?? 0),
            'tanggal_pengajuan' => $this->csvCell($row['tanggal_iso'] ?? ''),
            'supplier' => $this->csvCell($row['supplier'] ?? ''),
            'kategori' => $this->csvCell($row['kategori'] ?? ''),
            'anggaran' => round((float) ($row['anggaran_value'] ?? 0), 2),
            'total_realisasi' => round((float) ($row['total_realisasi_value'] ?? 0), 2),
            'status' => $this->csvCell($row['status'] ?? ''),
            'tanggal_selesai' => $this->csvCell($row['tgl_selesai_iso'] ?? ''),
        ];

        return array_map(fn (string $column) => $values[$column], $columnKeys);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function requestsForYear(int $year, mixed $search = null): Collection
    {
        $query = $this->baseQuery()->whereYear('tgl_pengajuan', $year);

        $this->applySearch($query, $search);

        return $query
            ->get()
            ->map(fn (PermohonanPengadaan $request): array => $this->row($request))
            ->values();
    }

    private function baseQuery(): Builder
    {
        return PermohonanPengadaan::query()
            ->with([
                'user',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
                'pembelian.supplier',
                'pembelian.invoice.pembayaran',
                'pembelian.distribusiBarang',
            ])
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id');
    }

    private function applySearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $requestId = $this->extractId($search);

        $query->where(function (Builder $request) use ($search, $requestId): void {
            $request
                ->where('unit_pemohon', 'like', "%{$search}%")
                ->orWhere('alasan', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user): Builder => $user
                    ->where('email', 'like', "%{$search}%"))
                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                    ->where('nama_barang', 'like', "%{$search}%"))
                ->orWhereHas('pembelian.supplier', fn (Builder $supplier): Builder => $supplier
                    ->where('supplier_name', 'like', "%{$search}%")
                    ->orWhere('jenis_barang', 'like', "%{$search}%"));

            if ($requestId !== null) {
                $request->orWhere('permohonan_id', $requestId);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function matchesFilters(array $row, array $filters, array $unitLabels = []): bool
    {
        if (! empty($filters['unit'])) {
            $rowUnit = trim((string) ($row['unit'] ?? ''));
            $rowKey = $this->unitKey($rowUnit);
            $canonicalUnit = $this->unitKey($unitLabels[$rowKey] ?? $rowUnit);

            if ($canonicalUnit !== $this->unitKey((string) $filters['unit'])) {
                return false;
            }
        }

        if (! empty($filters['kategori'])
            && $this->analyticsCategory((string) ($row['kategori_code'] ?? ''))
                !== $this->analyticsCategory((string) $filters['kategori'])) {
            return false;
        }

        if (isset($filters['supplier_id'])
            && (int) ($row['supplier_id'] ?? 0) !== (int) $filters['supplier_id']) {
            return false;
        }

        if (! empty($filters['status'])
            && $row['status_filter'] !== $this->normaliseStatusFilter((string) $filters['status'])) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isFinalDetailedReport(array $row): bool
    {
        $status = $row['status_filter'] ?? '';

        if (! in_array($status, array_keys(self::STATUS_LABELS), true)) {
            return false;
        }

        // A completed procurement must have an official supplier selected on its PO.
        // Keep legacy/inconsistent rows out of the final report until their source data is fixed.
        return $status !== 'selesai'
            || ($row['pembelian_id'] !== null && $row['supplier_id'] !== null);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(PermohonanPengadaan $request): array
    {
        $details = $request->detailBarangPengadaan;
        $purchases = $request->pembelian
            ->filter(fn (Pembelian $purchase): bool => $this->normalisePurchaseStatus($purchase->pembelian_status) !== 'dibatalkan')
            ->sortByDesc(fn (Pembelian $purchase): int => $this->dateTimestamp($purchase->tgl_pesan))
            ->values();
        $primaryPurchase = $purchases->first();
        $invoices = $purchases->flatMap(fn (Pembelian $purchase): Collection => $purchase->invoice);
        $distributions = $purchases->flatMap(fn (Pembelian $purchase): Collection => $purchase->distribusiBarang);
        $payments = $invoices->flatMap(fn ($invoice): Collection => $invoice->pembayaran);
        $statusCode = $request->statusNormal();
        $category = trim((string) ($primaryPurchase?->supplier?->jenis_barang ?? '')) ?: 'Lainnya';
        $invoiceValue = round((float) $invoices->sum(fn ($invoice): float => (float) $invoice->total), 2);
        $estimate = (float) ($request->estimasi_anggaran ?? 0);
        $realisasiValue = $invoiceValue > 0 ? $invoiceValue : $estimate;
        $completionDate = $this->completionDate(
            $statusCode,
            $request,
            $invoices,
            $payments,
            $distributions,
            $purchases
        );
        $latestDistribution = $distributions
            ->sortByDesc(fn (mixed $distribution): int => $this->dateTimestamp($distribution->distribusi_tgl))
            ->first();
        $distributionStatus = $this->distributionStatus($distributions);
        $realisasiDate = $this->latestDate([
            ...$invoices->pluck('tgl')->all(),
            ...$distributions->pluck('distribusi_tgl')->all(),
            ...$purchases->pluck('tgl_pesan')->all(),
            $request->tgl_pengajuan,
        ]);
        $timeline = $this->timeline(
            $request,
            $statusCode,
            $purchases,
            $primaryPurchase,
            $invoices,
            $payments,
            $distributions,
            $invoiceValue,
            $completionDate
        );

        return [
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'unit' => $request->unit_pemohon ?: $request->user?->email ?: '—',
            'barang' => $details->first()?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $this->quantityLabel($details->sum('detail_jumlah')),
            'qty_value' => (int) $details->sum('detail_jumlah'),
            'tanggal' => $this->dateLabel($request->tgl_pengajuan),
            'tanggal_iso' => $this->dateString($request->tgl_pengajuan),
            'anggaran' => $this->moneyLabel($estimate),
            'anggaran_value' => $estimate,
            'total_realisasi' => $this->moneyLabel($realisasiValue),
            'total_realisasi_value' => $realisasiValue,
            'supplier' => $primaryPurchase?->supplier?->supplier_name,
            'supplier_id' => $primaryPurchase?->supplier_id,
            'supplier_code' => $primaryPurchase?->supplier?->kodeSupplier(),
            'kategori' => $category,
            'kategori_code' => $this->normaliseCategory($category),
            'status' => $this->statusLabel($statusCode),
            'status_code' => $statusCode,
            'status_filter' => $this->statusFilter($statusCode),
            'tglSelesai' => $this->dateLabel($completionDate),
            'tgl_selesai' => $this->dateLabel($completionDate),
            'tgl_selesai_iso' => $this->dateString($completionDate),
            'distribusi' => $this->distributionLabel($distributionStatus),
            'distribusi_status' => $distributionStatus,
            'distribusi_tanggal' => $this->dateLabel($latestDistribution?->distribusi_tgl),
            'distribusi_tanggal_iso' => $this->dateString($latestDistribution?->distribusi_tgl),
            'pembelian_id' => $primaryPurchase?->pembelian_id,
            'invoice_total_value' => $invoiceValue,
            'tahun' => $this->yearOf($request->tgl_pengajuan),
            'realisasi_month' => $realisasiDate?->month,
            'realisasi_date_iso' => $this->dateString($realisasiDate),
            'timeline' => $timeline,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int|float|string>
     */
    private function metrics(Collection $rows): array
    {
        $approvedStatuses = ['disetujui', 'diproses_pembelian', 'selesai'];
        $totalValue = round((float) $rows->sum('total_realisasi_value'), 2);
        $approvedBudget = round(
            (float) $rows
                ->filter(fn (array $row): bool => in_array($row['status_code'], $approvedStatuses, true))
                ->sum('anggaran_value'),
            2
        );
        $completedItems = (int) $rows
            ->filter(fn (array $row): bool => $row['status_code'] === 'selesai')
            ->sum('qty_value');
        $rejected = $rows
            ->filter(fn (array $row): bool => $row['status_code'] === 'ditolak')
            ->count();

        return [
            'total_nilai_pengadaan' => $totalValue,
            'total_nilai_pengadaan_label' => $this->moneyLabel($totalValue),
            'total_anggaran_disetujui' => $approvedBudget,
            'total_anggaran_disetujui_label' => $this->moneyLabel($approvedBudget),
            'total_item_selesai' => $completedItems,
            'total_item' => (int) $rows->sum('qty_value'),
            'total_pengadaan_ditolak' => $rejected,
            'total_pengadaan' => $rows->count(),
        ];
    }

    /**
     * @param  array<string, int|float|string>  $current
     * @param  array<string, int|float|string>  $previous
     * @return array<int, array<string, mixed>>
     */
    private function cards(array $current, array $previous): array
    {
        return [
            $this->card(
                'total_nilai_pengadaan',
                'Total Nilai Pengadaan',
                $current['total_nilai_pengadaan'],
                $previous['total_nilai_pengadaan'],
                true,
                true
            ),
            $this->card(
                'total_anggaran_disetujui',
                'Total Anggaran Disetujui',
                $current['total_anggaran_disetujui'],
                $previous['total_anggaran_disetujui'],
                true,
                true
            ),
            $this->card(
                'total_item_selesai',
                'Total Item Selesai',
                $current['total_item_selesai'],
                $previous['total_item_selesai'],
                false,
                true
            ),
            $this->card(
                'total_pengadaan_ditolak',
                'Total Pengadaan Ditolak',
                $current['total_pengadaan_ditolak'],
                $previous['total_pengadaan_ditolak'],
                false,
                false
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(
        string $key,
        string $title,
        int|float|string $value,
        int|float|string $previous,
        bool $money,
        bool $higherIsBetter
    ): array {
        $currentValue = (float) $value;
        $previousValue = (float) $previous;
        $trend = $this->trend($currentValue, $previousValue, $higherIsBetter);

        return [
            'key' => $key,
            'title' => $title,
            'value' => $money ? $this->moneyLabel($currentValue) : number_format($currentValue, 0, ',', '.'),
            'value_numeric' => $money ? round($currentValue, 2) : (int) $currentValue,
            'trend' => $trend['label'],
            'trend_up' => $trend['up'],
            'previous_value_numeric' => $money ? round($previousValue, 2) : (int) $previousValue,
        ];
    }

    /**
     * @return array{label: string, up: bool}
     */
    private function trend(float $current, float $previous, bool $higherIsBetter): array
    {
        if ($previous === 0.0) {
            return [
                'label' => $current === 0.0 ? '—' : '↑ Baru',
                'up' => $current === 0.0 ? true : $higherIsBetter,
            ];
        }

        $change = round((($current - $previous) / $previous) * 100);

        if ($change === 0) {
            return ['label' => '— 0%', 'up' => true];
        }

        return [
            'label' => ($change > 0 ? '↑ ' : '↓ ').abs($change).'%'.'',
            'up' => $higherIsBetter ? $change > 0 : $change < 0,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $unitBudgetData
     * @return array<int, array<string, mixed>>
     */
    private function topUnits(Collection $rows, array $unitBudgetData): array
    {
        return $this->units($rows, 5, $unitBudgetData);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $unitBudgetData
     * @return array<int, array<string, mixed>>
     */
    private function units(Collection $rows, ?int $limit = null, array $unitBudgetData = []): array
    {
        /** @var array<string, float> $budgetAmounts */
        $budgetAmounts = $unitBudgetData['amounts'] ?? [];
        /** @var array<string, string> $unitLabels */
        $unitLabels = $unitBudgetData['labels'] ?? [];
        /** @var array<string, array{key: string, name: string, budget_value: float}> $budgetUnits */
        $budgetUnits = $unitBudgetData['units'] ?? [];

        $grouped = $rows
            ->groupBy(function (array $row) use ($unitLabels): string {
                $unit = trim((string) ($row['unit'] ?: 'Tidak diketahui'));
                $key = $this->unitKey($unit);

                return $this->unitKey($unitLabels[$key] ?? $unit);
            })
            ->map(function (Collection $unitRows, string $key) use ($unitLabels): array {
                $rawUnit = trim((string) ($unitRows->first()['unit'] ?? 'Tidak diketahui'));

                return [
                    'key' => $key,
                    'name' => $unitLabels[$this->unitKey($rawUnit)] ?? $rawUnit,
                    'value_numeric' => round((float) $unitRows->sum('total_realisasi_value'), 2),
                ];
            });

        foreach ($budgetUnits as $budgetUnit) {
            if (! $grouped->has($budgetUnit['key'])) {
                $grouped->put($budgetUnit['key'], [
                    'key' => $budgetUnit['key'],
                    'name' => $budgetUnit['name'],
                    'value_numeric' => 0,
                ]);
            }
        }

        $grouped = $grouped->sortByDesc('value_numeric');

        if ($limit !== null) {
            $grouped = $grouped->take($limit);
        }

        return $grouped
            ->values()
            ->map(function (array $unit) use ($budgetAmounts): array {
                $value = (float) $unit['value_numeric'];
                $budget = (float) ($budgetAmounts[$unit['key']] ?? 0);
                $percentage = $budget > 0 ? ($value / $budget) * 100 : 0;

                return [
                    'name' => $unit['name'],
                    'value_numeric' => $value,
                    'amount' => $this->moneyLabel($value),
                    'budget_value' => round($budget, 2),
                    'budget' => $this->moneyLabel($budget),
                    'pct' => min(100, max(0, round($percentage, 1))),
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function categories(Collection $rows): array
    {
        $itemsByCategory = array_fill_keys(array_keys(self::ANALYTICS_CATEGORY_LABELS), 0);

        $rows->each(function (array $row) use (&$itemsByCategory): void {
            $category = $this->analyticsCategory((string) ($row['kategori_code'] ?? ''));
            $itemsByCategory[$category] += max(0, (int) ($row['qty_value'] ?? 0));
        });

        $totalItems = array_sum($itemsByCategory);

        return collect($itemsByCategory)
            ->map(function (int $items, string $code) use ($totalItems): array {
                $percentage = $totalItems > 0 ? round(($items / $totalItems) * 100, 1) : 0;

                return [
                    'value' => $code,
                    'label' => self::ANALYTICS_CATEGORY_LABELS[$code],
                    'value_numeric' => $items,
                    'amount' => number_format($items, 0, ',', '.').' Item',
                    'item_count' => $items,
                    'percentage' => $percentage,
                    'item_percentage' => $percentage,
                ];
            })
            ->values()
            ->all();
    }

    private function analyticsCategory(string $category): string
    {
        return match ($this->normaliseCategory($category)) {
            'atk', 'alat_tulis_kantor' => 'alat_tulis_kantor',
            'peralatan',
            'peralatan_ti',
            'peralatan_teknologi_informasi',
            'peralatan_laboratorium',
            'perlengkapan_lab' => 'peralatan',
            default => 'perabotan',
        };
    }

    /**
     * @param  array<int, int>  $years
     * @param  array<string, mixed>  $filters
     * @return array<int, array{year: int, label: string, value_numeric: float, value: string}>
     */
    private function periodTrend(array $years, array $filters, array $unitLabels = []): array
    {
        return collect($years)
            ->map(function (int $year) use ($filters, $unitLabels): array {
                $value = round(
                    (float) $this->requestsForYear($year)
                        // Samakan cakupan nominal tren dengan grafik unit: hanya
                        // permohonan yang sudah memiliki PO pembelian.
                        ->filter(fn (array $row): bool => $row['pembelian_id'] !== null)
                        ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters, $unitLabels))
                        ->sum('total_realisasi_value'),
                    2
                );

                return [
                    'year' => $year,
                    'label' => (string) $year,
                    'value_numeric' => $value,
                    'value' => $this->moneyLabel($value),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function availableCategories(): array
    {
        return collect(self::ANALYTICS_CATEGORY_LABELS)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: int, label: string}>
     */
    private function availableSuppliers(int $year): array
    {
        return $this->requestsForYear($year)
            ->filter(fn (array $row): bool => $this->isFinalDetailedReport($row))
            ->filter(fn (array $row): bool => $row['supplier_id'] !== null
                && trim((string) ($row['supplier'] ?? '')) !== '')
            ->map(fn (array $row): array => [
                'value' => (int) $row['supplier_id'],
                'label' => trim((string) $row['supplier']),
            ])
            ->unique('value')
            ->sortBy(fn (array $supplier): string => strtolower($supplier['label']))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $unitBudgetData
     * @return array<int, array{value: string, label: string}>
     */
    private function availableUnits(int $year, array $unitBudgetData): array
    {
        /** @var array<string, string> $unitLabels */
        $unitLabels = $unitBudgetData['labels'] ?? [];
        /** @var array<string, array{key: string, name: string, budget_value: float}> $budgetUnits */
        $budgetUnits = $unitBudgetData['units'] ?? [];

        $units = collect($budgetUnits)
            ->pluck('name')
            ->merge(
                PermohonanPengadaan::query()
                    ->whereYear('tgl_pengajuan', $year)
                    ->pluck('unit_pemohon')
            )
            ->map(function (mixed $unit) use ($unitLabels): string {
                $name = trim((string) $unit);

                return trim((string) ($unitLabels[$this->unitKey($name)] ?? $name));
            })
            ->filter()
            ->unique(fn (string $unit): string => $this->unitKey($unit))
            ->sortBy(fn (string $unit): string => $this->unitKey($unit))
            ->values();

        return $units
            ->map(fn (string $unit): array => [
                'value' => $unit,
                'label' => $unit,
            ])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(): array
    {
        $years = PermohonanPengadaan::query()
            ->whereNotNull('tgl_pengajuan')
            ->pluck('tgl_pengajuan')
            ->map(fn (mixed $date): int => $this->yearOf($date))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        if (! $years->contains(now()->year)) {
            $years->prepend(now()->year);
        }

        return $years->values()->all();
    }

    /**
     * Menyediakan semua unit anggaran pada periode yang dipilih, beserta
     * alias kode/nama unit agar permohonan lama tetap cocok dengan anggaran.
     *
     * @return array<string, mixed>
     */
    private function unitBudgetData(int $year): array
    {
        $roles = Role::query()
            ->unit()
            ->get(['kode_unit', 'role_name', 'aktif', 'unit_aliases']);
        $data = [
            'amounts' => [],
            'labels' => [],
            'units' => [],
        ];

        $roles
            ->filter(fn (Role $role): bool => $role->aktif)
            ->each(function (Role $role) use (&$data): void {
                $name = trim((string) $role->role_name);
                $key = $this->unitKey($name);
                $data['units'][$key] = [
                    'key' => $key,
                    'name' => $name,
                    'budget_value' => 0,
                ];

                collect($role->unitValues())
                    ->map(static fn (mixed $unit): string => trim((string) $unit))
                    ->filter()
                    ->unique()
                    ->each(function (string $unit) use (&$data, $name): void {
                        $alias = $this->unitKey($unit);
                        $data['amounts'][$alias] = 0;
                        $data['labels'][$alias] = $name;
                    });
            });

        AnggaranUnit::query()
            ->where('tahun_anggaran', $year)
            ->get(['nama_unit', 'total_anggaran'])
            ->each(function (AnggaranUnit $budget) use ($roles, &$data): void {
                $budgetKey = $this->unitKey((string) $budget->nama_unit);
                $role = $roles->first(fn (Role $role): bool => in_array($budgetKey,
                    array_map(fn (string $value): string => $this->unitKey($value), $role->unitValues()), true));
                $name = trim((string) ($role?->role_name ?: $budget->nama_unit));
                $key = $this->unitKey($name);
                $amount = (float) $budget->total_anggaran;

                $data['units'][$key] = [
                    'key' => $key,
                    'name' => $name,
                    'budget_value' => (float) (($data['units'][$key]['budget_value'] ?? 0) + $amount),
                ];

                collect([$budget->nama_unit, ...($role?->unitValues() ?? [])])
                    ->map(static fn (mixed $unit): string => trim((string) $unit))
                    ->filter()
                    ->unique()
                    ->each(function (string $unit) use (&$data, $name, $amount): void {
                        $alias = $this->unitKey($unit);
                        $data['amounts'][$alias] = (float) (($data['amounts'][$alias] ?? 0) + $amount);
                        $data['labels'][$alias] = $name;
                    });
            });

        return $data;
    }

    private function unitKey(string $unit): string
    {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $unit)));
    }

    private function csvCell(mixed $value): string
    {
        $cell = trim((string) $value);

        return preg_match('/^[=+\-@]/', $cell) === 1 ? "'".$cell : $cell;
    }

    /**
     * Mengambil periode yang benar-benar dibuat pada Monitoring Anggaran.
     * Lima tahun terbaru dipilih, lalu diurutkan naik agar terbaca sebagai sumbu waktu.
     *
     * @return array<int, int>
     */
    private function budgetPeriodYears(): array
    {
        return AnggaranUnit::query()
            ->whereNotNull('tahun_anggaran')
            ->pluck('tahun_anggaran')
            ->map(static fn (mixed $year): int => (int) $year)
            ->filter(static fn (int $year): bool => $year >= 2000 && $year <= 2100)
            ->unique()
            ->sortDesc()
            ->take(5)
            ->sort()
            ->values()
            ->all();
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'selesai' => 'Selesai',
            'arsip' => 'Arsip',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Ditutup',
            'revisi_unit_pemohon',
            'diajukan',
            'menunggu_verifikasi_biro_2',
            'menunggu_approval_kepala_biro_2',
            'menunggu_approval_wr2' => 'Pending',
            'disetujui',
            'diproses_pembelian' => 'Dalam Proses',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function statusFilter(string $status): string
    {
        return match ($status) {
            'selesai' => 'selesai',
            'arsip' => 'arsip',
            'ditolak' => 'ditolak',
            'dibatalkan' => 'ditutup',
            'disetujui', 'diproses_pembelian' => 'dalam_proses',
            default => 'pending',
        };
    }

    private function normaliseStatusFilter(string $status): string
    {
        $normalised = strtolower(trim(str_replace('-', '_', $status)));

        return match ($normalised) {
            'dalam proses', 'dalam_proses', 'in_progress' => 'dalam_proses',
            'pending', 'menunggu', 'menunggu_verifikasi', 'menunggu_approval' => 'pending',
            'ditutup', 'ditutup_pengadaan' => 'ditutup',
            default => $normalised,
        };
    }

    private function normaliseCategory(string $category): string
    {
        $normalised = strtolower(trim($category));
        $normalised = preg_replace('/[^a-z0-9]+/i', '_', $normalised) ?? '';

        return trim($normalised, '_');
    }

    private function normalisePurchaseStatus(?string $status): string
    {
        return strtolower(trim(str_replace(' ', '_', (string) $status)));
    }

    private function normaliseDistributionStatus(?string $status): string
    {
        return strtolower(trim(str_replace(' ', '_', (string) $status)));
    }

    private function normalisePaymentStatus(?string $status): string
    {
        return strtolower(trim(str_replace(' ', '_', (string) $status)));
    }

    private function normaliseApprovalStatus(?string $status): string
    {
        return strtolower(trim(str_replace(' ', '_', (string) $status)));
    }

    private function distributionStatus(Collection $distributions): ?string
    {
        if ($distributions->contains(
            fn (mixed $distribution): bool => $this->normaliseDistributionStatus($distribution->distribusi_status) === 'diterima_unit'
        )) {
            return 'diterima_unit';
        }

        $latest = $distributions
            ->sortByDesc(fn (mixed $distribution): int => $this->dateTimestamp($distribution->distribusi_tgl))
            ->first();

        return $latest ? $this->normaliseDistributionStatus($latest->distribusi_status) : null;
    }

    private function distributionLabel(?string $status): ?string
    {
        return match ($status) {
            'diterima_unit' => 'Selesai Diterima',
            'menunggu_distribusi' => 'Menunggu Distribusi',
            'siap_distribusi' => 'Siap Distribusi',
            'dikirim' => 'Dikirim',
            'sedang_dalam_proses_distribusi' => 'Sedang Dalam Proses Distribusi',
            'tertunda' => 'Tertunda',
            default => $status ? ucfirst(str_replace('_', ' ', $status)) : null,
        };
    }

    private function completionDate(
        string $status,
        PermohonanPengadaan $request,
        Collection $invoices,
        Collection $payments,
        Collection $distributions,
        Collection $purchases
    ): ?CarbonImmutable {
        if ($status === 'selesai' || $status === 'arsip') {
            return $this->latestDate([
                ...$distributions
                    ->filter(fn (mixed $distribution): bool => $this->normaliseDistributionStatus($distribution->distribusi_status) === 'diterima_unit')
                    ->pluck('distribusi_tgl')
                    ->all(),
                ...$payments
                    ->filter(fn (mixed $payment): bool => $this->normalisePaymentStatus($payment->pembayaran_status) === 'berhasil')
                    ->pluck('pembayaran_tgl')
                    ->all(),
                ...$invoices->pluck('tgl')->all(),
                ...$purchases->pluck('tgl_pesan')->all(),
                $request->tgl_pengajuan,
            ]);
        }

        if (in_array($status, ['ditolak', 'dibatalkan'], true)) {
            return $this->latestDate([
                ...$request->approvalPengadaan->pluck('diputuskan_pada')->all(),
                $request->tgl_pengajuan,
            ]);
        }

        return null;
    }

    /**
     * @param  Collection<int, Pembelian>  $purchases
     */
    private function timeline(
        PermohonanPengadaan $request,
        string $statusCode,
        Collection $purchases,
        ?Pembelian $primaryPurchase,
        Collection $invoices,
        Collection $payments,
        Collection $distributions,
        float $invoiceValue,
        ?CarbonImmutable $completionDate
    ): array {
        $approvalVerification = $request->approvalPengadaan->first(
            fn (mixed $approval): bool => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2
        );
        $approvalHead = $request->approvalPengadaan->first(
            fn (mixed $approval): bool => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
        );
        $approvalWr2 = $request->approvalPengadaan->first(
            fn (mixed $approval): bool => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2
        );
        $verificationStatus = $this->normaliseApprovalStatus($approvalVerification?->approval_status);
        $headStatus = $this->normaliseApprovalStatus($approvalHead?->approval_status);
        $wr2Status = $this->normaliseApprovalStatus($approvalWr2?->approval_status);
        $headDone = $approvalHead !== null
            ? in_array($headStatus, ['disetujui', 'ditolak', 'revisi'], true)
            : in_array($statusCode, ['disetujui', 'diproses_pembelian', 'selesai', 'ditolak'], true);
        $verificationDone = $approvalVerification !== null
            ? in_array($verificationStatus, ['disetujui', 'ditolak', 'revisi'], true)
            : $headDone;
        $needsWr2 = $request->requiresWr2Approval() || $approvalWr2 !== null;
        $wr2Done = ! $needsWr2 || in_array($wr2Status, ['disetujui', 'ditolak'], true);
        $received = $distributions->contains(
            fn (mixed $distribution): bool => $this->normaliseDistributionStatus($distribution->distribusi_status) === 'diterima_unit'
        );
        $successfulPaymentValue = (float) $payments
            ->filter(fn (mixed $payment): bool => $this->normalisePaymentStatus($payment->pembayaran_status) === 'berhasil')
            ->sum(fn (mixed $payment): float => (float) $payment->pembayaran_jumlah);
        $paid = $invoiceValue > 0 && $successfulPaymentValue >= $invoiceValue;
        $latestPayment = $payments
            ->sortByDesc(fn (mixed $payment): int => $this->dateTimestamp($payment->pembayaran_tgl))
            ->first();
        $latestInvoice = $invoices
            ->sortByDesc(fn (mixed $invoice): int => $this->dateTimestamp($invoice->tgl))
            ->first();
        $latestDistribution = $distributions
            ->sortByDesc(fn (mixed $distribution): int => $this->dateTimestamp($distribution->distribusi_tgl))
            ->first();

        return [
            $this->timelineStep(
                'pengajuan',
                'Pengajuan Permohonan',
                'Permohonan berhasil dibuat beserta spesifikasi barang.',
                $request->tgl_pengajuan,
                'Unit Pemohon',
                true
            ),
            $this->timelineStep(
                'verifikasi_biro_2',
                'Verifikasi Dokumen',
                $verificationDone
                    ? ($approvalVerification?->catatan
                        ?: $approvalHead?->catatan
                        ?: 'Pemeriksaan dan keputusan Biro 2 telah dicatat.')
                    : 'Menunggu pemeriksaan dan keputusan Biro 2.',
                $approvalVerification?->diputuskan_pada ?? $approvalHead?->diputuskan_pada,
                $approvalVerification?->user?->email ?? $approvalHead?->user?->email ?? 'Biro 2',
                $verificationDone
            ),
            $this->timelineStep(
                'approval_wr2',
                'Approval Wakil Rektor 2',
                ! $needsWr2
                    ? 'Approval tingkat lanjut tidak diperlukan untuk permohonan ini.'
                    : ($wr2Done
                        ? ($approvalWr2?->catatan ?: 'Persetujuan WR2 telah dicatat.')
                        : 'Menunggu persetujuan Wakil Rektor 2.'),
                $approvalWr2?->diputuskan_pada,
                'Wakil Rektor 2',
                $wr2Done
            ),
            $this->timelineStep(
                'pembelian',
                'Proses Pembelian (PO)',
                $primaryPurchase
                    ? 'Transaksi pembelian telah dibuat dan diteruskan ke supplier.'
                    : 'Pembelian belum dibuat atau supplier belum dipilih.',
                $primaryPurchase?->tgl_pesan,
                'Biro 2',
                $primaryPurchase !== null
            ),
            $this->timelineStep(
                'invoice_barang',
                'Penerimaan Invoice & Barang',
                $latestInvoice
                    ? ($received
                        ? 'Invoice diterima dan barang telah tercatat untuk didistribusikan.'
                        : 'Invoice telah diterima dan menunggu penyelesaian penerimaan barang.')
                    : 'Invoice dan penerimaan barang belum tercatat.',
                $latestInvoice?->tgl,
                'Biro 2',
                $latestInvoice !== null && $received
            ),
            $this->timelineStep(
                'pembayaran',
                'Pembayaran Lunas',
                $paid
                    ? 'Pembayaran ke supplier telah dikonfirmasi lunas.'
                    : 'Pembayaran belum lunas atau masih menunggu proses Kasir.',
                $paid ? $latestPayment?->pembayaran_tgl : null,
                'Biro Keuangan',
                $paid
            ),
            $this->timelineStep(
                'distribusi',
                'Distribusi Barang',
                $latestDistribution
                    ? ($received
                        ? 'Barang telah diterima oleh unit pemohon.'
                        : 'Barang sedang menunggu proses distribusi atau konfirmasi unit.')
                    : 'Distribusi barang belum tercatat.',
                $latestDistribution?->distribusi_tgl,
                'Biro 2',
                $received
            ),
            $this->timelineStep(
                'selesai',
                'Pengadaan Selesai',
                $statusCode === 'selesai'
                    ? 'Unit telah mengkonfirmasi penerimaan barang. Siklus ditutup.'
                    : 'Siklus pengadaan belum berstatus selesai.',
                $completionDate,
                'Sistem',
                $statusCode === 'selesai'
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function timelineStep(
        string $key,
        string $title,
        string $description,
        mixed $date,
        string $actor,
        bool $done
    ): array {
        return [
            'key' => $key,
            'title' => $title,
            'desc' => $description,
            'date' => $this->dateTimeLabel($date),
            'date_iso' => $this->dateTimeString($date),
            'actor' => $actor,
            'done' => $done,
        ];
    }

    private function quantityLabel(int $quantity): string
    {
        return $quantity > 0 ? $quantity.' Unit' : '—';
    }

    private function moneyLabel(float|int $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    private function dateLabel(mixed $date): ?string
    {
        $parsed = $this->toDate($date);

        return $parsed?->locale('id')->translatedFormat('j M Y');
    }

    private function dateTimeLabel(mixed $date): string
    {
        $parsed = $this->toDateTime($date);

        return $parsed?->locale('id')->translatedFormat('j M Y, H:i') ?? '—';
    }

    private function dateString(mixed $date): ?string
    {
        return $this->toDate($date)?->toDateString();
    }

    private function dateTimeString(mixed $date): ?string
    {
        return $this->toDateTime($date)?->toIso8601String();
    }

    private function dateTimestamp(mixed $date): int
    {
        return $this->toDateTime($date)?->getTimestamp() ?? 0;
    }

    private function yearOf(mixed $date): int
    {
        return $this->toDate($date)?->year ?? now()->year;
    }

    private function toDate(mixed $date): ?CarbonImmutable
    {
        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date);
        }

        try {
            return CarbonImmutable::parse($date);
        } catch (\Throwable) {
            return null;
        }
    }

    private function toDateTime(mixed $date): ?CarbonImmutable
    {
        return $this->toDate($date);
    }

    /**
     * @param  array<int, mixed>  $dates
     */
    private function latestDate(array $dates): ?CarbonImmutable
    {
        $latest = null;

        foreach ($dates as $date) {
            $parsed = $this->toDate($date);

            if ($parsed !== null && ($latest === null || $parsed->greaterThan($latest))) {
                $latest = $parsed;
            }
        }

        return $latest;
    }

    private function extractId(string $search): ?int
    {
        if (preg_match('/^PRM-\d{4}-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
    }
}
