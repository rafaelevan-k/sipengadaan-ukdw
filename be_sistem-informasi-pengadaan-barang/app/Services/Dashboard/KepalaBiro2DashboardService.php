<?php

namespace App\Services\Dashboard;

use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KepalaBiro2DashboardService
{
    private const STATUS_VERIFIKASI = [
        'diajukan',
        'Diajukan',
        'menunggu_verifikasi_biro_2',
        'Menunggu Verifikasi',
        'Menunggu Verifikasi Biro 2',
    ];

    private const STATUS_APPROVAL_KEPALA = [
        'menunggu_approval_kepala_biro_2',
        'Pending Kepala Biro',
        'Pending Kepala Biro 2',
    ];

    private const STATUS_APPROVAL_WR2 = [
        'menunggu_approval_wr2',
        'Pending WR2',
    ];

    private const STATUS_REVISI = [
        'revisi_unit_pemohon',
        'Revisi',
        'Revisi Unit Pemohon',
    ];

    private const STATUS_SELESAI = ['selesai', 'Selesai'];

    private const STATUS_PEMBELIAN_SELESAI = [
        'selesai',
        'Selesai',
        'po_selesai',
        'PO Selesai',
    ];

    private const STATUS_TIDAK_AKTIF = [
        'selesai',
        'Selesai',
        'dibatalkan',
        'Dibatalkan',
        'ditolak',
        'Ditolak',
    ];

    private const STATUS_PEMBELIAN_AKTIF = [
        'menunggu_supplier',
        'Menunggu Supplier',
        'dipesan',
        'Dipesan',
        'diproses',
        'Diproses',
        'barang_diterima',
        'Barang Diterima',
    ];

    private const STATUS_PEMBAYARAN_AKTIF = [
        'menunggu',
        'Menunggu',
        'diproses',
        'Diproses',
    ];

    private const STATUS_DISTRIBUSI_AKTIF = [
        'menunggu_distribusi',
        'Menunggu Distribusi',
        'siap_distribusi',
        'Siap Distribusi',
        'dikirim',
        'Dikirim',
        'sedang_dalam_proses_distribusi',
        'Sedang Dalam Proses Distribusi',
        'barang_belum_lengkap_sesuai',
        'Barang Belum Lengkap/Sesuai',
        'tertunda',
        'Tertunda',
    ];

    private const CATEGORY_LABELS = [
        'peralatan' => 'Peralatan',
        'perabotan' => 'Perabotan',
        'alat_tulis_kantor' => 'Alat Tulis Kantor',
    ];

    private const BATAS_MENDESAK_HARI = 3;

    /**
     * @return array<string, mixed>
     */
    public function getDashboard(): array
    {
        $today = now()->startOfDay();
        $urgentDate = $today->copy()->subDays(self::BATAS_MENDESAK_HARI);

        $waitingVerification = $this->permohonanByStatuses(self::STATUS_VERIFIKASI);
        $waitingHeadApproval = $this->permohonanByStatuses(self::STATUS_APPROVAL_KEPALA);
        $waitingWr2Approval = $this->permohonanByStatuses(self::STATUS_APPROVAL_WR2)
            ->where('estimasi_anggaran', '>', PermohonanPengadaan::WR2_APPROVAL_THRESHOLD);
        $activePurchases = Pembelian::query()->whereIn('pembelian_status', self::STATUS_PEMBELIAN_AKTIF);
        $activeDistributions = DistribusiBarang::query()
            ->whereIn('distribusi_status', self::STATUS_DISTRIBUSI_AKTIF)
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_SELESAI));

        $unpaidInvoiceCount = $this->unpaidInvoices()->count();
        $pendingPaymentCount = Pembayaran::query()
            ->whereIn('pembayaran_status', self::STATUS_PEMBAYARAN_AKTIF)
            ->count();
        $overdueDistributionCount = (clone $activeDistributions)
            ->whereDate('distribusi_tgl', '<', $today)
            ->count();
        $urgentVerificationCount = (clone $waitingVerification)
            ->whereDate('tgl_pengajuan', '<=', $urgentDate)
            ->count();
        $urgentApprovalCount = (clone $waitingHeadApproval)
            ->whereDate('tgl_pengajuan', '<=', $urgentDate)
            ->count()
            + (clone $waitingWr2Approval)
                ->whereDate('tgl_pengajuan', '<=', $urgentDate)
                ->count();

        $summary = [
            'waiting_verification' => (clone $waitingVerification)->count(),
            'requests_this_month' => PermohonanPengadaan::query()
                ->whereBetween('tgl_pengajuan', [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()])
                ->count(),
            'urgent_verification' => $urgentVerificationCount,
            'waiting_head_approval' => (clone $waitingHeadApproval)->count(),
            'waiting_wr2_approval' => (clone $waitingWr2Approval)->count(),
            'urgent_approval' => $urgentApprovalCount,
            'active_purchases' => (clone $activePurchases)->count(),
            'active_purchase_value' => (string) Invoice::query()
                ->whereHas('pembelian', fn (Builder $query) => $query
                    ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_AKTIF))
                ->sum('total'),
            'unpaid_invoices' => $unpaidInvoiceCount,
            'pending_payments' => $pendingPaymentCount,
            'active_distributions' => (clone $activeDistributions)->count(),
            'overdue_distributions' => $overdueDistributionCount,
        ];

        return [
            'summary' => $summary,
            'pipeline' => $this->pipeline($summary),
            'approval_requests' => $this->latestApprovalRequests($today),
            'category_expenses' => $this->paidCategoryExpenses(),
            'activities' => $this->latestActivities(),
            'capabilities' => [
                'organization_unit_available' => false,
                'budget_estimate_available' => false,
                'sla_available' => false,
                'audit_log_available' => true,
            ],
        ];
    }

    private function permohonanByStatuses(array $statuses): Builder
    {
        return PermohonanPengadaan::query()->whereIn('permohonan_status', $statuses);
    }

    private function unpaidInvoices(): Collection
    {
        return Invoice::query()
            ->leftJoin('pembayaran', 'invoice.invoice_id', '=', 'pembayaran.invoice_id')
            ->select(['invoice.invoice_id', 'invoice.total'])
            ->groupBy('invoice.invoice_id', 'invoice.total')
            ->havingRaw(
                "COALESCE(SUM(CASE WHEN LOWER(pembayaran.pembayaran_status) = 'berhasil' THEN pembayaran.pembayaran_jumlah ELSE 0 END), 0) < invoice.total"
            )
            ->get();
    }

    /**
     * @return array<int, array{code: string, label: string, total_value: float}>
     */
    private function paidCategoryExpenses(): array
    {
        $totals = array_fill_keys(array_keys(self::CATEGORY_LABELS), 0.0);

        Pembayaran::query()
            ->with('invoice.pembelian.supplier')
            ->whereRaw("LOWER(TRIM(pembayaran_status)) = ?", ['berhasil'])
            ->get()
            ->each(function (Pembayaran $payment) use (&$totals): void {
                $category = $this->normaliseExpenseCategory(
                    $payment->invoice?->pembelian?->supplier?->jenis_barang
                );

                if ($category === null) {
                    return;
                }

                $totals[$category] += (float) $payment->pembayaran_jumlah;
            });

        return collect($totals)
            ->map(fn (float $total, string $code): array => [
                'code' => $code,
                'label' => self::CATEGORY_LABELS[$code],
                'total_value' => round($total, 2),
            ])
            ->sortByDesc('total_value')
            ->values()
            ->all();
    }

    private function normaliseExpenseCategory(?string $category): ?string
    {
        return match (strtolower(trim((string) $category))) {
            'peralatan',
            'peralatan ti',
            'peralatan teknologi informasi',
            'peralatan laboratorium',
            'perlengkapan lab' => 'peralatan',
            'perabotan' => 'perabotan',
            'atk',
            'alat tulis kantor' => 'alat_tulis_kantor',
            default => null,
        };
    }

    /**
     * @param  array<string, int|string>  $summary
     * @return array<int, array<string, int|string|bool>>
     */
    private function pipeline(array $summary): array
    {
        return [
            ['key' => '01', 'label' => 'Permohonan', 'count' => $summary['requests_this_month'], 'urgent' => false],
            ['key' => '02', 'label' => 'Verifikasi', 'count' => $summary['waiting_verification'], 'urgent' => $summary['urgent_verification'] > 0],
            ['key' => '03', 'label' => 'Approval Kepala', 'count' => $summary['waiting_head_approval'], 'urgent' => $summary['urgent_approval'] > 0],
            ['key' => '04', 'label' => 'Approval WR2', 'count' => $summary['waiting_wr2_approval'], 'urgent' => $summary['urgent_approval'] > 0],
            ['key' => '05', 'label' => 'Pembelian', 'count' => $summary['active_purchases'], 'urgent' => false],
            ['key' => '06', 'label' => 'Invoice Belum Lunas', 'count' => $summary['unpaid_invoices'], 'urgent' => false],
            ['key' => '07', 'label' => 'Pembayaran', 'count' => $summary['pending_payments'], 'urgent' => false],
            ['key' => '08', 'label' => 'Distribusi', 'count' => $summary['active_distributions'], 'urgent' => $summary['overdue_distributions'] > 0],
            ['key' => '09', 'label' => 'Selesai', 'count' => $this->permohonanByStatuses(self::STATUS_SELESAI)->count(), 'urgent' => false],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestApprovalRequests(CarbonInterface $today): array
    {
        return PermohonanPengadaan::query()
            ->with(['user.role', 'detailBarangPengadaan', 'pembelian.invoice'])
            ->whereNotIn('permohonan_status', self::STATUS_TIDAK_AKTIF)
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id')
            ->limit(5)
            ->get()
            ->map(function (PermohonanPengadaan $request) use ($today): array {
                $firstItem = $request->detailBarangPengadaan->first();
                $remainingItems = max(0, $request->detailBarangPengadaan->count() - 1);
                $invoiceValue = $request->pembelian
                    ->flatMap(fn (Pembelian $purchase) => $purchase->invoice)
                    ->sum(fn (Invoice $invoice) => (float) $invoice->total);
                $ageDays = (int) max(0, $request->tgl_pengajuan->diffInDays($today));

                return [
                    'id' => $request->permohonan_id,
                    'reference' => $this->reference('PRM', $request->tgl_pengajuan, $request->permohonan_id),
                    'applicant' => $request->rolePengaju(),
                    'item' => $firstItem
                        ? $firstItem->nama_barang.($remainingItems > 0 ? " +{$remainingItems} barang" : '')
                        : 'Detail barang belum tersedia',
                    'invoice_value' => $invoiceValue > 0 ? (string) $invoiceValue : null,
                    'status' => $request->permohonan_status,
                    'pending_at' => $this->pendingAt($request->permohonan_status),
                    'submitted_at' => $request->tgl_pengajuan->toDateString(),
                    'age_days' => $ageDays,
                    'is_overdue' => $ageDays >= self::BATAS_MENDESAK_HARI,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestActivities(): array
    {
        $events = collect();

        PermohonanPengadaan::query()->with('user')->latest('tgl_pengajuan')->limit(5)->get()
            ->each(function (PermohonanPengadaan $request) use ($events): void {
                $events->push($this->activity(
                    $request->tgl_pengajuan,
                    $request->user?->email ?? 'Unit Pemohon',
                    'mengajukan permohonan pengadaan',
                    $this->reference('PRM', $request->tgl_pengajuan, $request->permohonan_id),
                    'permohonan'
                ));
            });

        Pembelian::query()->with('supplier')->latest('tgl_pesan')->limit(5)->get()
            ->each(function (Pembelian $purchase) use ($events): void {
                $events->push($this->activity(
                    $purchase->tgl_pesan,
                    'Biro 2',
                    'membuat pembelian melalui '.($purchase->supplier?->supplier_name ?? 'supplier'),
                    $this->reference('PBL', $purchase->tgl_pesan, $purchase->pembelian_id),
                    'pembelian'
                ));
            });

        Invoice::query()->latest('tgl')->limit(5)->get()
            ->each(function (Invoice $invoice) use ($events): void {
                $events->push($this->activity(
                    $invoice->tgl,
                    'Unit Logistik',
                    'mencatat invoice supplier',
                    $invoice->invoice_nomor,
                    'invoice'
                ));
            });

        Pembayaran::query()->latest('pembayaran_tgl')->limit(5)->get()
            ->each(function (Pembayaran $payment) use ($events): void {
                $events->push($this->activity(
                    $payment->pembayaran_tgl,
                    'Unit Kasir',
                    'mencatat pembayaran '.$payment->pembayaran_jenis.' ('.$payment->pembayaran_status.')',
                    $this->reference('PAY', $payment->pembayaran_tgl, $payment->pembayaran_id),
                    'pembayaran'
                ));
            });

        DistribusiBarang::query()
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereIn('pembelian_status', self::STATUS_PEMBELIAN_SELESAI))
            ->latest('distribusi_tgl')
            ->limit(5)
            ->get()
            ->each(function (DistribusiBarang $distribution) use ($events): void {
                $events->push($this->activity(
                    $distribution->distribusi_tgl,
                    'Biro 2',
                    'mencatat distribusi kepada '.$distribution->penerima,
                    $this->reference('DST', $distribution->distribusi_tgl, $distribution->distribusi_id),
                    'distribusi'
                ));
            });

        return $events
            ->sortByDesc('sort_at')
            ->take(5)
            ->map(fn (array $event): array => collect($event)->except('sort_at')->all())
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function activity(CarbonInterface $date, string $actor, string $action, string $reference, string $type): array
    {
        return [
            'actor' => $actor,
            'action' => $action,
            'reference' => $reference,
            'event_date' => $date->toDateString(),
            'type' => $type,
            'sort_at' => $date->toDateString(),
        ];
    }

    private function pendingAt(string $status): ?string
    {
        return match (true) {
            in_array($status, self::STATUS_VERIFIKASI, true) => 'Biro 2',
            in_array($status, self::STATUS_APPROVAL_KEPALA, true) => 'Kepala Biro 2',
            in_array($status, self::STATUS_APPROVAL_WR2, true) => 'Wakil Rektor 2',
            in_array($status, self::STATUS_REVISI, true) => 'Unit Pemohon',
            default => null,
        };
    }

    private function reference(string $prefix, CarbonInterface $date, int $id): string
    {
        return sprintf('%s-%s-%04d', $prefix, $date->format('Y'), $id);
    }
}
