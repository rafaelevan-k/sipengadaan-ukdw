<?php

namespace App\Services\Dashboard;

use App\Models\PermohonanPengadaan;
use App\Models\User;
use App\Services\Identity\UnitPemohonIdentityService;
use App\Services\Identity\UnitProcurementAccessService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class UnitPemohonDashboardService
{
    private const FINAL_STATUSES = [
        'selesai',
        'ditolak',
        'dibatalkan',
        'arsip',
        'ditutup',
    ];

    private const VERIFICATION_STATUSES = [
        'diajukan',
        'menunggu_verifikasi_biro_2',
    ];

    private const READY_DISTRIBUTION_STATUSES = [
        'siap_distribusi',
        'dikirim',
        'sedang_dalam_proses_distribusi',
    ];

    public function __construct(
        private readonly UnitPemohonIdentityService $identity,
        private readonly UnitProcurementAccessService $access,
    ) {}

    /**
     * @param  array<string, int|string|null>  $filters
     * @return array<string, mixed>
     */
    public function getDashboard(array $filters = []): array
    {
        $user = $this->identity->resolve($filters);
        $requests = $user ? $this->loadRequests($user) : collect();

        return [
            'profile' => $this->profile($user, $requests),
            'summary' => $this->summary($requests),
            'recent_requests' => $requests
                ->take(5)
                ->map(fn (PermohonanPengadaan $request): array => $this->requestRow($request))
                ->values()
                ->all(),
            'capabilities' => [
                'create_request' => true,
                'track_request_status' => true,
                'confirm_receipt' => true,
                'connected_to_biro_2_flow' => true,
            ],
        ];
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function loadRequests(User $user): Collection
    {
        return $this->access->constrain(PermohonanPengadaan::query(), $user)
            ->with([
                'user',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
                'pembelian.supplier',
                'pembelian.invoice.pembayaran',
                'pembelian.distribusiBarang',
            ])
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id')
            ->get();
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return array<string, mixed>
     */
    private function profile(?User $user, Collection $requests): array
    {
        $unitCode = $user?->unit_pemohon;

        // Keep old rows readable while the unit identity migration is adopted.
        $unitCode ??= $requests
            ->pluck('unit_pemohon')
            ->filter(fn ($unit): bool => filled($unit))
            ->first();

        if (! $unitCode && str_contains(strtolower((string) $user?->email), 'pemohon.fti')) {
            $unitCode = 'FTI';
        }

        return [
            'user_id' => $user?->user_id,
            'name' => $user?->email ?? 'Unit Pemohon',
            'unit' => $this->unitLabel($unitCode),
            'unit_code' => $unitCode,
            'role' => 'Unit Pemohon',
        ];
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return array<string, int>
     */
    private function summary(Collection $requests): array
    {
        $statusCounts = $requests->countBy(
            fn (PermohonanPengadaan $request): string => $request->statusNormal()
        );

        $approvedThisMonth = $requests
            ->filter(fn (PermohonanPengadaan $request): bool => $this->approvedThisMonth($request))
            ->count();

        $readyToReceive = $requests
            ->filter(fn (PermohonanPengadaan $request): bool => in_array(
                $this->latestDistributionStatus($request),
                self::READY_DISTRIBUTION_STATUSES,
                true
            ))
            ->count();

        return [
            'pengajuan_aktif' => $requests
                ->filter(fn (PermohonanPengadaan $request): bool => $this->isActive($request))
                ->count(),
            'menunggu_verifikasi' => $statusCounts->only(self::VERIFICATION_STATUSES)->sum(),
            'disetujui_bulan_ini' => $approvedThisMonth,
            'barang_siap_diterima' => $readyToReceive,
            'total_pengajuan' => $requests->count(),
            'pengajuan_selesai' => $statusCounts->get('selesai', 0),
            'pengajuan_ditolak' => $statusCounts->get('ditolak', 0),
            'pengajuan_revisi' => $statusCounts->get('revisi_unit_pemohon', 0),
        ];
    }

    private function approvedThisMonth(PermohonanPengadaan $request): bool
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        return $request->approvalPengadaan->contains(function ($approval) use ($start, $end): bool {
            $decisionDate = $approval->diputuskan_pada;
            $status = strtolower(str_replace(' ', '_', trim((string) $approval->approval_status)));

            return in_array($status, ['disetujui', 'approved', 'approve'], true)
                && $decisionDate instanceof CarbonInterface
                && $decisionDate->betweenIncluded($start, $end);
        });
    }

    private function isActive(PermohonanPengadaan $request): bool
    {
        return ! in_array($request->statusNormal(), self::FINAL_STATUSES, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestRow(PermohonanPengadaan $request): array
    {
        $mainItem = $request->detailBarangPengadaan->first();
        $requestStatus = $request->statusNormal();
        $distributionStatus = $this->latestDistributionStatus($request);
        $purchaseStatus = $this->latestPurchaseStatus($request);
        $status = $this->displayStatus($requestStatus, $distributionStatus);
        $sla = $request->ringkasanSla();
        $approval = $request->approvalPengadaan
            ->sortByDesc(fn ($item): int => $item->diputuskan_pada?->getTimestamp() ?? 0)
            ->first();
        $quantity = $request->detailBarangPengadaan->sum(
            fn ($detail): int => (int) $detail->detail_jumlah
        );

        return [
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'barang' => $mainItem
                ? $mainItem->detail_jumlah.'x '.$mainItem->nama_barang
                : 'Detail barang belum tersedia',
            'nama_barang' => $mainItem?->nama_barang,
            'qty' => $mainItem ? $mainItem->detail_jumlah.' Unit' : '—',
            'total_item' => $request->detailBarangPengadaan->count(),
            'total_quantity' => $quantity,
            'tanggal' => $request->tgl_pengajuan?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $request->tgl_pengajuan?->toDateString(),
            'status' => $status,
            'status_code' => $requestStatus,
            'stage_code' => $distributionStatus ?: $requestStatus,
            'pendingDi' => $this->pendingAt($requestStatus, $distributionStatus, $purchaseStatus),
            'pending_at' => $this->pendingAt($requestStatus, $distributionStatus, $purchaseStatus),
            'anggaran' => 'Rp '.number_format((int) $request->estimasi_anggaran, 0, ',', '.'),
            'estimasi_anggaran' => (int) $request->estimasi_anggaran,
            'prioritas' => ucfirst($request->prioritasNormal()),
            'prioritas_code' => $request->prioritasNormal(),
            'alasan' => $request->alasan,
            'sla' => $sla['label'],
            'slaOverdue' => $sla['overdue'],
            'sla_hari' => $request->slaHari(),
            'sla_deadline' => $sla['deadline'],
            'sla_sisa_hari' => $sla['days_remaining'],
            'purchase_status' => $purchaseStatus,
            'distribution_status' => $distributionStatus,
            'approval_note' => $approval?->catatan,
            'is_active' => $this->isActive($request),
        ];
    }

    private function displayStatus(string $requestStatus, ?string $distributionStatus): string
    {
        return match ($distributionStatus) {
            'siap_distribusi' => 'Siap Distribusi',
            'dikirim' => 'Dikirim',
            'sedang_dalam_proses_distribusi' => 'Sedang Dalam Proses Distribusi',
            'barang_belum_lengkap_sesuai' => 'Barang Belum Lengkap/Sesuai',
            'diterima_unit' => 'Selesai',
            default => match ($requestStatus) {
                'diajukan', 'menunggu_verifikasi_biro_2' => 'Menunggu Verifikasi',
                'menunggu_approval_kepala_biro_2' => 'Pending Kepala Biro',
                'menunggu_approval_wr2' => 'Pending WR2',
                'revisi_unit_pemohon' => 'Revisi Diminta',
                'disetujui' => 'Disetujui',
                'diproses_pembelian' => 'Diproses Pembelian',
                'ditolak' => 'Ditolak',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                default => ucfirst(str_replace('_', ' ', $requestStatus)),
            },
        };
    }

    private function pendingAt(
        string $requestStatus,
        ?string $distributionStatus,
        ?string $purchaseStatus,
    ): string {
        return match (true) {
            $distributionStatus === 'barang_belum_lengkap_sesuai' => 'Biro 2 / Gudang',
            $distributionStatus === 'siap_distribusi' => 'Gudang / Biro 2',
            in_array($distributionStatus, ['dikirim', 'sedang_dalam_proses_distribusi'], true) => 'Unit Pemohon',
            $distributionStatus === 'diterima_unit' => '—',
            in_array($requestStatus, ['diajukan', 'menunggu_verifikasi_biro_2'], true) => 'Biro 2',
            $requestStatus === 'menunggu_approval_kepala_biro_2' => 'Kepala Biro 2',
            $requestStatus === 'menunggu_approval_wr2' => 'Wakil Rektor 2',
            $requestStatus === 'revisi_unit_pemohon' => 'Unit Pemohon',
            in_array($requestStatus, ['disetujui', 'diproses_pembelian'], true)
                || filled($purchaseStatus) => 'Tim Pembelian',
            default => '—',
        };
    }

    private function latestPurchaseStatus(PermohonanPengadaan $request): ?string
    {
        $purchase = $request->pembelian
            ->sortByDesc(fn ($item): int => $item->tgl_pesan?->getTimestamp() ?? 0)
            ->first();

        return $purchase
            ? strtolower(str_replace(' ', '_', trim((string) $purchase->pembelian_status)))
            : null;
    }

    private function latestDistributionStatus(PermohonanPengadaan $request): ?string
    {
        $distribution = $request->pembelian
            ->flatMap(fn ($purchase) => $purchase->distribusiBarang)
            ->sortByDesc(fn ($item): int => $item->distribusi_tgl?->getTimestamp() ?? 0)
            ->first();

        return $distribution
            ? strtolower(str_replace(' ', '_', trim((string) $distribution->distribusi_status)))
            : null;
    }

    private function unitLabel(?string $unitCode): string
    {
        return match (strtolower(trim((string) $unitCode))) {
            'fti', 'fakultas teknologi informasi' => 'Fakultas Teknologi Informasi',
            default => $unitCode ?: 'Unit Pemohon',
        };
    }
}
