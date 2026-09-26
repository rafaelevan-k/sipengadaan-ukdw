<?php

namespace App\Services\Dashboard;

use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Services\Procurement\DamageReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KrtDashboardService
{
    private const RECENT_LIMIT = 5;

    /**
     * The request form stores the reason as a controlled label, while older
     * demo/legacy rows contain a longer explanation. Matching both spellings
     * keeps the dashboard useful without classifying ordinary procurement as
     * a damage-replacement request.
     */
    private const DAMAGE_REASON_PATTERNS = [
        '%rusak%',
        '%kerusak%',
    ];

    public function __construct(
        private readonly DamageReportService $damageReports,
    ) {}

    /**
     * Return the KRT dashboard while retaining the original report contract.
     *
     * `recent_reports` and the original `summary` keys are still consumed by
     * the existing KRT pages. The request-based queue is exposed separately
     * through `request_summary` and `recent_requests` so callers can use the
     * procurement request as the source of truth.
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $legacyDashboard = $this->damageReports->dashboard();
        $requests = $this->forwardedDamageReplacementRequests();
        $requestSummary = $this->requestSummary($requests);
        $recentRequests = $requests
            ->take(self::RECENT_LIMIT)
            ->map(fn (PermohonanPengadaan $request): array => $this->requestData($request))
            ->values()
            ->all();

        return [
            'summary' => [
                ...$legacyDashboard['summary'],
                'total_permohonan_rusak' => $requestSummary['total'],
                'permohonan_rusak_aktif' => $requestSummary['aktif'],
                'permohonan_rusak_menunggu_verifikasi' => $requestSummary['menunggu_verifikasi'],
                'permohonan_rusak_terverifikasi' => $requestSummary['terverifikasi_rusak'],
            ],
            'request_summary' => $requestSummary,
            'recent_reports' => $legacyDashboard['recent_reports'],
            'recent_requests' => $recentRequests,
            // Alias with the domain name makes the source explicit for new
            // consumers while `recent_requests` remains the short contract.
            'permohonan_pengadaan' => $recentRequests,
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * A request belongs in the KRT queue only when:
     * 1. its reason indicates replacement because of damage;
     * 2. it has the linked damage report submitted by the requester; and
     * 3. Biro 2 has forwarded that report, represented by the persisted
     *    `diteruskan_ke_krt_at` marker.
     *
     * @return Collection<int, PermohonanPengadaan>
     */
    private function forwardedDamageReplacementRequests(): Collection
    {
        return PermohonanPengadaan::query()
            ->where(function (Builder $query): void {
                foreach (self::DAMAGE_REASON_PATTERNS as $index => $pattern) {
                    $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                    $query->{$method}('LOWER(alasan) LIKE ?', [$pattern]);
                }
            })
            ->whereHas('laporanKerusakan', function (Builder $query): void {
                $query->whereNotNull('diteruskan_ke_krt_at');
            })
            ->with([
                'user',
                'detailBarangPengadaan',
                'laporanKerusakan.user',
                'laporanKerusakan.verifikasiKerusakan.user',
                'laporanKerusakan.permohonanPengadaan',
            ])
            ->get()
            ->sort(function (PermohonanPengadaan $left, PermohonanPengadaan $right): int {
                $leftDate = $left->laporanKerusakan?->diteruskan_ke_krt_at?->getTimestamp()
                    ?? $left->tgl_pengajuan?->getTimestamp()
                    ?? 0;
                $rightDate = $right->laporanKerusakan?->diteruskan_ke_krt_at?->getTimestamp()
                    ?? $right->tgl_pengajuan?->getTimestamp()
                    ?? 0;

                if ($leftDate !== $rightDate) {
                    return $rightDate <=> $leftDate;
                }

                return $right->permohonan_id <=> $left->permohonan_id;
            })
            ->values();
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return array<string, int>
     */
    private function requestSummary(Collection $requests): array
    {
        $statusCounts = $requests
            ->map(fn (PermohonanPengadaan $request): string => $this->reportStatus($request))
            ->countBy();
        $active = $statusCounts->only(LaporanKerusakan::STATUS_AKTIF)->sum();

        return [
            'total' => $requests->count(),
            'diteruskan_ke_krt' => $requests->count(),
            'aktif' => (int) $active,
            'menunggu_verifikasi' => (int) $statusCounts->get(
                LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
                0
            ),
            'perlu_pengecekan_ulang' => (int) $statusCounts->get(
                LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG,
                0
            ),
            'terverifikasi_rusak' => (int) $statusCounts->get(
                LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
                0
            ),
            'tidak_rusak' => (int) $statusCounts->get(LaporanKerusakan::STATUS_TIDAK_RUSAK, 0),
            'ditutup' => (int) $statusCounts->get(LaporanKerusakan::STATUS_DITUTUP, 0),
            'selesai_verifikasi' => $requests->count() - (int) $active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function requestData(PermohonanPengadaan $request): array
    {
        $report = $request->laporanKerusakan;
        $reportData = $this->damageReports->reportData($report);
        $mainItem = $request->detailBarangPengadaan->first();
        $requestStatus = $request->statusNormal();
        $reportStatus = $this->reportStatus($request);
        $details = $request->detailBarangPengadaan
            ->map(fn ($detail): array => [
                'detail_id' => $detail->detail_id,
                'nama_barang' => $detail->nama_barang,
                'jumlah' => (int) $detail->detail_jumlah,
                'satuan' => $detail->satuan,
                'unit_desc' => $detail->unit_desc,
                'vendor_rekomendasi_user' => $detail->vendor_rekomendasi_user,
                'harga_satuan' => (int) $detail->harga_satuan,
                'subtotal' => (int) $detail->detail_jumlah * (int) $detail->harga_satuan,
                'spesifikasi' => $detail->spesifikasi,
                'catatan' => $detail->catatan,
            ])
            ->values()
            ->all();

        return [
            'source' => 'permohonan_pengadaan',
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'permohonan_code' => $request->kodePermohonan(),
            'laporan_id' => $report->laporan_id,
            'laporan_code' => $reportData['id'],
            'user_id' => $request->user_id,
            'pelapor' => $request->rolePengaju(),
            'unit' => $request->unit_pemohon ?: ($request->user?->email ?? '-'),
            'barang' => $mainItem?->nama_barang ?? $report->nama_barang,
            'nama_barang' => $mainItem?->nama_barang ?? $report->nama_barang,
            'qty' => $mainItem ? $mainItem->detail_jumlah.' '.($mainItem->satuan ?: 'Unit') : '—',
            'qty_value' => $mainItem ? (int) $mainItem->detail_jumlah : 0,
            'total_item' => $request->detailBarangPengadaan->count(),
            'total_quantity' => (int) $request->detailBarangPengadaan->sum(
                fn ($detail): int => (int) $detail->detail_jumlah
            ),
            'tanggal' => $request->tgl_pengajuan?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $request->tgl_pengajuan?->toDateString(),
            'tanggal_lapor' => $reportData['tanggal'],
            'tanggal_lapor_iso' => $reportData['tanggal_iso'],
            'alasan' => $request->alasan,
            'catatan' => $request->catatan,
            'lokasi' => $report->lokasi,
            'deskripsi' => $report->deskripsi,
            'urgensi' => $reportData['urgensi'],
            'urgensi_code' => $reportData['urgensi_code'],
            'status' => $this->reportStatusLabel($reportStatus),
            'status_code' => $reportStatus,
            'laporan_status' => $reportStatus,
            'status_laporan' => $this->reportStatusLabel($reportStatus),
            'convertible' => false,
            'status_permohonan' => $this->requestStatusLabel($requestStatus),
            'status_permohonan_code' => $requestStatus,
            'permohonan_status' => $this->requestStatusLabel($requestStatus),
            'permohonan_status_code' => $requestStatus,
            'diteruskan_ke_krt' => true,
            'diteruskan_oleh_biro_2' => true,
            'diteruskan_ke_krt_at' => $report->diteruskan_ke_krt_at?->toIso8601String(),
            'foto_file' => $reportData['foto_file'],
            'foto_url' => $reportData['foto_url'],
            'verifikasi' => $reportData['verifikasi'],
            'latest_verification' => $reportData['latest_verification'],
            'detail_barang' => $details,
        ];
    }

    private function reportStatus(PermohonanPengadaan $request): string
    {
        return $request->laporanKerusakan?->statusNormal()
            ?? LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI;
    }

    private function reportStatusLabel(string $status): string
    {
        return match ($status) {
            LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG => 'Perlu Pengecekan Ulang',
            LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK => 'Terverifikasi Rusak',
            LaporanKerusakan::STATUS_TIDAK_RUSAK => 'Tidak Rusak',
            LaporanKerusakan::STATUS_DITUTUP => 'Ditutup',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function requestStatusLabel(string $status): string
    {
        return match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => 'Menunggu Verifikasi Biro 2',
            'menunggu_approval_kepala_biro_2' => 'Menunggu Approval Kepala Biro 2',
            'menunggu_approval_wr2' => 'Menunggu Approval WR2',
            'revisi_unit_pemohon' => 'Revisi Unit Pemohon',
            'disetujui' => 'Disetujui',
            'diproses_pembelian' => 'Diproses Pembelian',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
