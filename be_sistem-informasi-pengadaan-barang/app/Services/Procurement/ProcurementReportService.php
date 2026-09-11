<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Supplier;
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
    private const CATEGORY_LABELS = [
        'peralatan_ti' => 'Peralatan TI',
        'perlengkapan_lab' => 'Perlengkapan Lab',
        'atk' => 'ATK',
        'perabotan' => 'Perabotan',
        'infrastruktur' => 'Infrastruktur',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'selesai' => 'Selesai',
        'arsip' => 'Arsip',
        'ditutup' => 'Ditutup',
        'ditolak' => 'Ditolak',
        'dalam_proses' => 'Dalam Proses',
        'pending' => 'Pending',
    ];

    /**
     * @var array<int, string>
     */
    private const MONTH_LABELS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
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

        $rows = $this->requestsForYear($year, $filters['q'] ?? null)
            ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters))
            ->values();

        $analyticsRows = $this->requestsForYear($year)
            ->merge($this->requestsForYear($year - 1))
            ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters))
            ->values();

        $selectedRows = $analyticsRows
            ->filter(fn (array $row): bool => $row['tahun'] === $year)
            ->values();
        $previousRows = $analyticsRows
            ->filter(fn (array $row): bool => $row['tahun'] === $year - 1)
            ->values();

        $selectedMetrics = $this->metrics($selectedRows);
        $previousMetrics = $this->metrics($previousRows);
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
                    'top_units' => $this->topUnits($selectedRows),
                    'categories' => $this->categories($selectedRows),
                    'total_items' => $selectedMetrics['total_item'],
                    'total_records' => $selectedRows->count(),
                    'monthly_trend' => $this->monthlyTrend($selectedRows),
                    'period' => $year,
                    'previous_period' => $year - 1,
                ],
                'filters' => [
                    'years' => $this->availableYears(),
                    'categories' => $this->availableCategories(),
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
                    'kategori' => (string) ($filters['kategori'] ?? ''),
                    'status' => (string) ($filters['status'] ?? ''),
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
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
                    ->where('user_name', 'like', "%{$search}%"))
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
    private function matchesFilters(array $row, array $filters): bool
    {
        if (! empty($filters['kategori'])
            && $row['kategori_code'] !== $this->normaliseCategory((string) $filters['kategori'])) {
            return false;
        }

        if (! empty($filters['status'])
            && $row['status_filter'] !== $this->normaliseStatusFilter((string) $filters['status'])) {
            return false;
        }

        return true;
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
            'unit' => $request->unit_pemohon ?: $request->user?->user_name ?: '—',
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
     * @return array<int, array<string, mixed>>
     */
    private function topUnits(Collection $rows): array
    {
        $grouped = $rows
            ->groupBy(fn (array $row): string => $row['unit'] ?: 'Tidak diketahui')
            ->map(fn (Collection $unitRows, string $name): array => [
                'name' => $name,
                'value_numeric' => round((float) $unitRows->sum('total_realisasi_value'), 2),
            ])
            ->sortByDesc('value_numeric')
            ->take(5)
            ->values();
        $maximum = (float) ($grouped->max('value_numeric') ?? 0);

        return $grouped
            ->map(function (array $unit) use ($maximum): array {
                $value = (float) $unit['value_numeric'];

                return [
                    ...$unit,
                    'amount' => $this->moneyLabel($value),
                    'pct' => $maximum > 0 ? (int) round(($value / $maximum) * 100) : 0,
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
        $grouped = $rows->groupBy('kategori_code');
        $totalValue = (float) $rows->sum('total_realisasi_value');
        $totalItems = (int) $rows->sum('qty_value');
        $options = collect($this->availableCategories());

        return $options
            ->map(function (array $category) use ($grouped, $totalValue, $totalItems): array {
                $categoryRows = $grouped->get($category['value'], collect());
                $value = round((float) $categoryRows->sum('total_realisasi_value'), 2);
                $items = (int) $categoryRows->sum('qty_value');

                return [
                    ...$category,
                    'value_numeric' => $value,
                    'amount' => $this->moneyLabel($value),
                    'item_count' => $items,
                    'percentage' => $totalValue > 0 ? (int) round(($value / $totalValue) * 100) : 0,
                    'item_percentage' => $totalItems > 0 ? (int) round(($items / $totalItems) * 100) : 0,
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function monthlyTrend(Collection $rows): array
    {
        return collect(self::MONTH_LABELS)
            ->map(function (string $label, int $month) use ($rows): array {
                $value = round(
                    (float) $rows
                        ->filter(fn (array $row): bool => $row['realisasi_month'] === $month)
                        ->sum('total_realisasi_value'),
                    2
                );

                return [
                    'month' => $month,
                    'label' => $label,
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
        $labels = collect(array_values(self::CATEGORY_LABELS));

        Supplier::query()
            ->whereNotNull('jenis_barang')
            ->where('jenis_barang', '<>', '')
            ->pluck('jenis_barang')
            ->each(fn (mixed $label) => $labels->push(trim((string) $label)));

        return $labels
            ->push('Lainnya')
            ->filter()
            ->unique(fn (string $label): string => $this->normaliseCategory($label))
            ->map(fn (string $label): array => [
                'value' => $this->normaliseCategory($label),
                'label' => $label,
            ])
            ->values()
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
        $needsWr2 = $approvalWr2 !== null
            || (bool) ($approvalHead?->perlu_approval_wr2)
            || $statusCode === 'menunggu_approval_wr2';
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
                $approvalVerification?->user?->user_name ?? $approvalHead?->user?->user_name ?? 'Biro 2',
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
