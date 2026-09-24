<?php

namespace App\Services\Procurement;

use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class ProcurementPipelineService
{
    /**
     * Presentation metadata is kept here so the API and the final pipeline
     * component always render the same nine stages.
     *
     * @var array<int, array{key: string, label: string, active: bool}>
     */
    private const STAGES = [
        ['key' => '01', 'label' => 'Permohonan Masuk', 'active' => true],
        ['key' => '02', 'label' => 'Verifikasi Biro 2', 'active' => true],
        ['key' => '03', 'label' => 'Approval Kepala Biro 2', 'active' => true],
        ['key' => '04', 'label' => 'Approval WR2', 'active' => true],
        ['key' => '05', 'label' => 'Proses Pembelian', 'active' => true],
        ['key' => '06', 'label' => 'Invoice', 'active' => true],
        ['key' => '07', 'label' => 'Pembayaran', 'active' => true],
        ['key' => '08', 'label' => 'Distribusi', 'active' => true],
        ['key' => '09', 'label' => 'Selesai', 'active' => false],
    ];

    /**
     * The database currently contains both the recommended machine values
     * and legacy display labels. The API must aggregate both representations.
     *
     * @var array<string, array<int, string>>
     */
    private const REQUEST_STATUS_VARIANTS = [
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
        'disetujui' => ['disetujui', 'Disetujui'],
        'diproses_pembelian' => ['diproses_pembelian', 'Diproses Pembelian'],
        'selesai' => ['selesai', 'Selesai'],
    ];

    private const ACTIVE_PURCHASE_STATUSES = [
        'menunggu_supplier',
        'Menunggu Supplier',
        'dipesan',
        'Dipesan',
        'diproses',
        'Diproses',
        'barang_diterima',
        'Barang Diterima',
    ];

    private const PENDING_PAYMENT_STATUSES = [
        'menunggu',
        'Menunggu',
        'diproses',
        'Diproses',
    ];

    private const ACTIVE_DISTRIBUTION_STATUSES = [
        'menunggu_distribusi',
        'Menunggu Distribusi',
        'siap_distribusi',
        'Siap Distribusi',
        'dikirim',
        'Dikirim',
        'sedang_dalam_proses_distribusi',
        'Sedang Dalam Proses Distribusi',
        'tertunda',
        'Tertunda',
    ];

    /**
     * @return array{stages: array<int, array<string, int|string|bool>>, generated_at: string}
     */
    public function getPipeline(): array
    {
        $today = CarbonImmutable::today();
        $requestStages = $this->requestStageData($today);
        $counts = [
            '01' => $requestStages['counts']['diajukan'],
            '02' => $requestStages['counts']['menunggu_verifikasi_biro_2'],
            '03' => $requestStages['counts']['menunggu_approval_kepala_biro_2'],
            '04' => $requestStages['counts']['menunggu_approval_wr2'],
            '05' => $this->purchaseStageCount(),
            '06' => $this->unpaidInvoiceCount(),
            '07' => $this->pendingPaymentCount(),
            '08' => $this->activeDistributionCount(),
            '09' => $this->requestCount('selesai'),
        ];

        $urgent = [
            '01' => $requestStages['urgent']['diajukan'] > 0,
            '02' => $requestStages['urgent']['menunggu_verifikasi_biro_2'] > 0,
            '03' => $requestStages['urgent']['menunggu_approval_kepala_biro_2'] > 0,
            '04' => $requestStages['urgent']['menunggu_approval_wr2'] > 0,
            '05' => false,
            // An unpaid invoice remains an actionable item; its due-date detail
            // is exposed by the Unit Kasir dashboard.
            '06' => $counts['06'] > 0,
            '07' => false,
            '08' => $this->overdueDistributionCount($today) > 0,
            '09' => false,
        ];

        $maximumCount = max(array_values($counts));

        return [
            'stages' => array_map(
                function (array $stage) use ($counts, $urgent, $maximumCount): array {
                    $count = $counts[$stage['key']];

                    return [
                        'key' => $stage['key'],
                        'label' => $stage['label'],
                        'count' => $count,
                        'active' => $stage['active'],
                        'urgent' => $urgent[$stage['key']],
                        'progressPct' => $this->progressPercentage($count, $maximumCount),
                    ];
                },
                self::STAGES
            ),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{counts: array<string, int>, urgent: array<string, int>}
     */
    private function requestStageData(CarbonInterface $today): array
    {
        $statuses = [
            'diajukan',
            'menunggu_verifikasi_biro_2',
            'menunggu_approval_kepala_biro_2',
            'menunggu_approval_wr2',
        ];

        $requests = PermohonanPengadaan::query()
            ->whereIn('permohonan_status', $this->statusVariants($statuses))
            ->get();

        $counts = array_fill_keys($statuses, 0);
        $urgent = array_fill_keys($statuses, 0);

        foreach ($requests as $request) {
            $status = $request->statusNormal();

            if (! array_key_exists($status, $counts)) {
                continue;
            }

            if ($status === 'menunggu_approval_wr2' && ! $request->requiresWr2Approval()) {
                continue;
            }

            $counts[$status]++;

            if ($request->ringkasanSla($today)['days_remaining'] <= 1) {
                $urgent[$status]++;
            }
        }

        return compact('counts', 'urgent');
    }

    private function purchaseStageCount(): int
    {
        $activePurchases = Pembelian::query()
            ->whereIn('pembelian_status', self::ACTIVE_PURCHASE_STATUSES)
            ->count();

        $approvedWithoutPurchase = PermohonanPengadaan::query()
            ->whereIn(
                'permohonan_status',
                $this->statusVariants(['disetujui', 'diproses_pembelian'])
            )
            ->whereDoesntHave('pembelian')
            ->count();

        return $activePurchases + $approvedWithoutPurchase;
    }

    private function unpaidInvoiceCount(): int
    {
        return Invoice::query()
            ->leftJoin('pembayaran', 'invoice.invoice_id', '=', 'pembayaran.invoice_id')
            ->select(['invoice.invoice_id', 'invoice.total'])
            ->groupBy('invoice.invoice_id', 'invoice.total')
            ->havingRaw(
                "COALESCE(SUM(CASE WHEN LOWER(pembayaran.pembayaran_status) = 'berhasil' THEN pembayaran.pembayaran_jumlah ELSE 0 END), 0) < invoice.total"
            )
            ->get()
            ->count();
    }

    private function pendingPaymentCount(): int
    {
        return Pembayaran::query()
            ->whereIn('pembayaran_status', self::PENDING_PAYMENT_STATUSES)
            ->count();
    }

    private function activeDistributionCount(): int
    {
        return DistribusiBarang::query()
            ->whereIn('distribusi_status', self::ACTIVE_DISTRIBUTION_STATUSES)
            ->count();
    }

    private function overdueDistributionCount(CarbonInterface $today): int
    {
        return DistribusiBarang::query()
            ->whereIn('distribusi_status', self::ACTIVE_DISTRIBUTION_STATUSES)
            ->whereDate('distribusi_tgl', '<', $today)
            ->count();
    }

    private function requestCount(string $status): int
    {
        return PermohonanPengadaan::query()
            ->whereIn('permohonan_status', $this->statusVariants([$status]))
            ->count();
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array<int, string>
     */
    private function statusVariants(array $statuses): array
    {
        return collect($statuses)
            ->flatMap(fn (string $status): array => self::REQUEST_STATUS_VARIANTS[$status] ?? [$status])
            ->unique()
            ->values()
            ->all();
    }

    private function progressPercentage(int $count, int $maximumCount): int
    {
        if ($count === 0 || $maximumCount === 0) {
            return 0;
        }

        return (int) round(($count / $maximumCount) * 100);
    }
}
