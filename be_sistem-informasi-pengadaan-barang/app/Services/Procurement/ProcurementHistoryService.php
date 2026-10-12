<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProcurementHistoryService
{
    private const DEFAULT_PER_PAGE = 5;

    private const CATEGORY_LABELS = [
        'peralatan' => 'Peralatan',
        'perabotan' => 'Perabotan',
        'alat_tulis_kantor' => 'Alat Tulis Kantor',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'selesai' => 'Selesai',
        'arsip' => 'Arsip',
        'ditutup' => 'Ditutup',
        'ditolak' => 'Ditolak',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $filterOptions = $this->availableHistoryOptions();
        $page = max((int) ($filters['page'] ?? 1), 1);
        $perPage = min(max((int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE), 1), 100);
        $year = $this->nullableYear($filters['tahun'] ?? null);

        $query = $this->baseQuery()->whereIn(
            'permohonan_status',
            $this->historyStatusVariants()
        );

        if ($year !== null) {
            $query->whereYear('tgl_pengajuan', $year);
        }

        $this->applySearch($query, $filters['q'] ?? null);

        $rows = $query
            ->get()
            ->map(fn (PermohonanPengadaan $request): array => $this->row($request))
            ->filter(fn (array $row): bool => $this->matchesFilters($row, $filters))
            ->sort(function (array $left, array $right): int {
                $dateOrder = ($right['_sort_timestamp'] ?? 0) <=> ($left['_sort_timestamp'] ?? 0);

                return $dateOrder !== 0
                    ? $dateOrder
                    : strcmp((string) $left['id'], (string) $right['id']);
            })
            ->values();

        $total = $rows->count();
        $lastPage = max((int) ceil($total / $perPage), 1);
        $offset = ($page - 1) * $perPage;

        $items = $rows
            ->forPage($page, $perPage)
            ->map(function (array $row): array {
                unset($row['_sort_timestamp']);

                return $row;
            })
            ->values()
            ->all();

        return [
            'items' => $items,
            'meta' => [
                'summary' => $this->summary($rows),
                'filters' => [
                    'years' => $this->availableYears(),
                    'categories' => $filterOptions['categories'],
                    'statuses' => $filterOptions['statuses'],
                ],
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'from' => $total > 0 && $offset < $total ? $offset + 1 : null,
                    'to' => $total > 0 && $offset < $total
                        ? min($offset + $perPage, $total)
                        : null,
                ],
                'query' => [
                    'q' => (string) ($filters['q'] ?? ''),
                    'tahun' => $year,
                    'kategori' => (string) ($filters['kategori'] ?? ''),
                    'status' => $this->normaliseStatusFilter((string) ($filters['status'] ?? 'riwayat')),
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Return the same summary data used by the history table and its filters.
     *
     * @return array<string, int>
     */
    private function summary(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'selesai' => $rows->where('status_filter', 'selesai')->count(),
            'arsip' => $rows->where('status_filter', 'arsip')->count(),
            'ditutup' => $rows->where('status_filter', 'ditutup')->count(),
            'ditolak' => $rows->where('status_filter', 'ditolak')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function timeline(PermohonanPengadaan $request): array
    {
        $request->load([
            'user',
            'detailBarangPengadaan',
            'approvalPengadaan.user',
            'pembelian.supplier',
            'pembelian.invoice.pembayaran',
            'pembelian.distribusiBarang',
        ]);

        $row = $this->row($request, true);
        unset($row['_sort_timestamp']);

        return $row;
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

    /**
     * @return array<int, string>
     */
    private function historyStatusVariants(): array
    {
        return [
            'selesai',
            'Selesai',
            'arsip',
            'Arsip',
            'ditolak',
            'Ditolak',
            'dibatalkan',
            'Dibatalkan',
            'ditutup',
            'Ditutup',
        ];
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
                    ->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('vendor_rekomendasi_user', 'like', "%{$search}%"))
                ->orWhereHas('pembelian.supplier', fn (Builder $supplier): Builder => $supplier
                    ->where('supplier_name', 'like', "%{$search}%")
                    ->orWhere('jenis_barang', 'like', "%{$search}%"));

            if ($requestId !== null) {
                $request->orWhere('permohonan_id', $requestId);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $filters
     */
    private function matchesFilters(array $row, array $filters): bool
    {
        $category = trim((string) ($filters['kategori'] ?? ''));
        if ($category !== '' && $category !== 'semua'
            && $row['kategori_code'] !== $this->normaliseCategory($category)) {
            return false;
        }

        $status = $this->normaliseStatusFilter((string) ($filters['status'] ?? 'riwayat'));
        if (! in_array($status, ['', 'riwayat', 'semua'], true)
            && $row['status_filter'] !== $status) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function row(PermohonanPengadaan $request, bool $includeTimeline = false): array
    {
        $details = $request->detailBarangPengadaan;
        $purchases = $request->pembelian
            ->filter(fn (Pembelian $purchase): bool => $this->normalisePurchaseStatus($purchase->pembelian_status) !== 'dibatalkan')
            ->sortByDesc(fn (Pembelian $purchase): int => $this->dateTimestamp($purchase->tgl_pesan))
            ->values();
        $primaryPurchase = $purchases->first();
        $selectedSupplier = $primaryPurchase?->supplier?->supplier_name;
        $recommendedSupplier = $this->recommendedSupplierLabel($details);
        $supplierName = $selectedSupplier ?: $recommendedSupplier;
        $invoices = $purchases->flatMap(fn (Pembelian $purchase): Collection => $purchase->invoice);
        $distributions = $purchases->flatMap(fn (Pembelian $purchase): Collection => $purchase->distribusiBarang);
        $payments = $invoices->flatMap(fn ($invoice): Collection => $invoice->pembayaran);
        $statusCode = $this->requestStatus($request);
        $itemCategory = $details->pluck('kategori_barang')
            ->map(fn (mixed $value): string => trim((string) $value))
            ->first(fn (string $value): bool => $value !== '');
        $category = $itemCategory ?: trim((string) ($primaryPurchase?->supplier?->jenis_barang ?? ''));
        $category = self::CATEGORY_LABELS[$this->normaliseCategory($category)] ?? ($category ?: 'Lainnya');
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

        $row = [
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'unit' => $request->unit_pemohon ?: $request->user?->email ?: '—',
            'barang' => $details->first()?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $this->quantityLabel((int) $details->sum('detail_jumlah')),
            'qty_value' => (int) $details->sum('detail_jumlah'),
            'tanggal' => $this->dateLabel($request->tgl_pengajuan),
            'tanggal_iso' => $this->dateString($request->tgl_pengajuan),
            'anggaran' => $this->moneyLabel($estimate),
            'anggaran_value' => $estimate,
            'total_realisasi' => $this->moneyLabel($realisasiValue),
            'total_realisasi_value' => $realisasiValue,
            'supplier' => $supplierName,
            'supplier_source' => $selectedSupplier ? 'po' : ($recommendedSupplier ? 'rekomendasi' : null),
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
            '_sort_timestamp' => $this->dateTimestamp($completionDate ?? $request->tgl_pengajuan),
        ];

        if ($includeTimeline) {
            $row['timeline'] = $this->buildTimeline(
                $request,
                $statusCode,
                $primaryPurchase,
                $invoices,
                $payments,
                $distributions,
                $invoiceValue,
                $completionDate
            );
        }

        return $row;
    }

    /**
     * Before a purchase order exists, show the supplier recommendation entered
     * by the requester. It is informational and does not mean a supplier has
     * been formally selected for a purchase.
     */
    private function recommendedSupplierLabel(Collection $details): ?string
    {
        $suppliers = $details
            ->pluck('vendor_rekomendasi_user')
            ->map(fn (mixed $supplier): string => trim((string) $supplier))
            ->filter()
            ->unique(fn (string $supplier): string => mb_strtolower($supplier))
            ->values();

        return $suppliers->isEmpty() ? null : $suppliers->implode(', ');
    }

    /**
     * @param  Collection<int, Pembelian>  $purchases
     */
    private function buildTimeline(
        PermohonanPengadaan $request,
        string $statusCode,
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
            : in_array($statusCode, ['disetujui', 'diproses_pembelian', 'selesai', 'arsip', 'ditolak'], true);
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
        $invoiceAndGoodsDate = $this->latestDate([
            $latestInvoice?->tgl,
            $latestDistribution?->distribusi_tgl,
        ]);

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
                $invoiceAndGoodsDate,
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
                match ($statusCode) {
                    'selesai' => 'Unit telah mengkonfirmasi penerimaan barang. Siklus ditutup.',
                    'arsip' => 'Siklus pengadaan telah selesai dan disimpan sebagai arsip.',
                    'ditolak' => 'Permohonan berakhir dengan keputusan ditolak.',
                    'dibatalkan' => 'Siklus pengadaan ditutup sebelum selesai.',
                    default => 'Siklus pengadaan belum berstatus selesai.',
                },
                $completionDate,
                'Sistem',
                in_array($statusCode, ['selesai', 'arsip'], true)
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

    private function requestStatus(PermohonanPengadaan $request): string
    {
        $status = strtolower(trim(str_replace(' ', '_', (string) $request->permohonan_status)));

        return match ($status) {
            'ditutup', 'dibatalkan' => 'dibatalkan',
            'arsip' => 'arsip',
            'selesai' => 'selesai',
            'ditolak' => 'ditolak',
            default => $request->statusNormal(),
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'selesai' => 'Selesai',
            'arsip' => 'Arsip',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Ditutup',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function statusFilter(string $status): string
    {
        return $status === 'dibatalkan' ? 'ditutup' : $status;
    }

    private function normaliseStatusFilter(string $status): string
    {
        $normalised = strtolower(trim(str_replace('-', '_', $status)));

        return match ($normalised) {
            'ditutup_pengadaan', 'dibatalkan' => 'ditutup',
            'selesai', 'arsip', 'ditolak', 'ditutup', 'riwayat', 'semua' => $normalised,
            default => $normalised,
        };
    }

    private function normaliseCategory(string $category): string
    {
        $normalised = strtolower(trim($category));
        $normalised = preg_replace('/[^a-z0-9]+/i', '_', $normalised) ?? '';

        $normalised = trim($normalised, '_');

        return $normalised === 'atk' ? 'alat_tulis_kantor' : $normalised;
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
        if (in_array($status, ['selesai', 'arsip'], true)) {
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
     * Use the supported item categories and derive status choices from the
     * current final history rows.
     *
     * @return array{
     *     categories: array<int, array{value: string, label: string}>,
     *     statuses: array<int, array{value: string, label: string}>
     * }
     */
    private function availableHistoryOptions(): array
    {
        $rows = $this->baseQuery()
            ->whereIn('permohonan_status', $this->historyStatusVariants())
            ->get()
            ->map(fn (PermohonanPengadaan $request): array => $this->row($request));

        $categories = collect(self::CATEGORY_LABELS)
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();

        $statuses = collect(self::STATUS_LABELS)
            ->filter(fn (string $label, string $value): bool => $rows->contains(
                fn (array $row): bool => $row['status_filter'] === $value
            ))
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'statuses' => $statuses,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(): array
    {
        return PermohonanPengadaan::query()
            ->whereIn('permohonan_status', $this->historyStatusVariants())
            ->whereNotNull('tgl_pengajuan')
            ->pluck('tgl_pengajuan')
            ->map(fn (mixed $date): int => $this->yearOf($date))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function nullableYear(mixed $year): ?int
    {
        if ($year === null || $year === '') {
            return null;
        }

        return (int) $year;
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
