<?php

namespace App\Http\Resources;

use App\Models\ApprovalPengadaan;
use App\Models\LaporanKerusakan;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PermohonanPengadaanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['laporanKerusakan.verifikasiKerusakan']);
        $mainItem = $this->detailBarangPengadaan->first();
        $damageReport = $this->laporanKerusakan;
        $sla = $this->ringkasanSla();
        $status = $this->statusNormal();
        $krtVerification = $this->krtVerificationMetadata();
        $decision = $this->decisionMetadata($request, $status, $krtVerification);

        return [
            'permohonan_id' => $this->permohonan_id,
            'id' => $this->kodePermohonan(),
            'user_id' => $this->user_id,
            'pengaju' => $this->rolePengaju(),
            'unit' => $this->unit_pemohon ?: $this->user?->email ?: '—',
            'tanggal' => $this->tgl_pengajuan->locale('id')->translatedFormat('j M Y'),
            'tanggal_iso' => $this->tgl_pengajuan->toDateString(),
            'nama_pengaju' => $this->rolePengaju(),
            'nomor_tor_kas_bon_permintaan' => $this->nomor_tor_kas_bon_permintaan,
            'tanggal_tor_kas_bon_permintaan' => $this->tanggal_tor_kas_bon_permintaan?->toDateString(),
            'kode_budget_coa' => $this->kode_budget_coa,
            'nama_kegiatan' => $this->nama_kegiatan,
            'tanggal_dibutuhkan' => $this->tanggal_dibutuhkan?->toDateString(),
            'tujuan_pengiriman' => $this->tujuan_pengiriman,
            'barang' => $mainItem?->nama_barang ?? '—',
            'qty' => $mainItem ? $mainItem->detail_jumlah.' Unit' : '—',
            'alasan' => $this->alasan,
            'catatan' => $this->catatan,
            'anggaran' => 'Rp '.number_format((int) $this->estimasi_anggaran, 0, ',', '.'),
            'estimasi_anggaran' => (int) $this->estimasi_anggaran,
            'requires_wr2_approval' => $this->requiresWr2Approval(),
            'requires_krt_verification' => $krtVerification['required'],
            'krt_verification_status' => $krtVerification['status'],
            'krt_verification_label' => $krtVerification['label'],
            'krt_verification_note' => $krtVerification['note'],
            'lampiran_file' => $this->lampiran_file,
            'lampiran_url' => $this->lampiran_file
                ? '/api/v1/permohonan-pengadaan/'.$this->permohonan_id.'/lampiran'
                : null,
            'surat_permintaan_pembelian_file' => $this->surat_permintaan_pembelian_file,
            'nomor_surat_permintaan_pembelian' => $this->nomorSuratPermintaanPembelian(),
            'surat_permintaan_pembelian_url' => $this->surat_permintaan_pembelian_file
                ? '/api/v1/permohonan-pengadaan/'.$this->permohonan_id.'/surat-permintaan-pembelian'
                : null,
            'prioritas' => ucfirst($this->prioritasNormal()),
            'prioritas_code' => $this->prioritasNormal(),
            'status' => $this->statusLabel($status),
            'status_code' => $status,
            'can_revise' => $status === 'revisi_unit_pemohon'
                && $request->user() !== null
                && (int) $this->user_id === (int) $request->user()->user_id
                && in_array($request->user()->role?->code(), [Role::UNIT_PEMOHON, Role::WAKIL_REKTOR_2], true),
            'pendingDi' => $this->pendingDi($status),
            'sla' => $sla['label'],
            'slaOverdue' => $sla['overdue'],
            'sla_hari' => $this->slaHari(),
            'sla_deadline' => $sla['deadline'],
            'sla_sisa_hari' => $sla['days_remaining'],
            'can_decide' => $decision['can_decide'],
            'decision_role' => $decision['role'],
            'available_decisions' => $decision['decisions'],
            'laporan_kerusakan' => $damageReport
                ? [
                    'laporan_id' => $damageReport->laporan_id,
                    'nama_barang' => $damageReport->nama_barang,
                    'lokasi' => $damageReport->lokasi,
                    'deskripsi' => $damageReport->deskripsi,
                    'tanggal' => $damageReport->tgl_lapor?->toDateString(),
                ]
                : null,
            'detail_barang' => $this->detailBarangPengadaan->map(fn ($detail): array => [
                'detail_id' => $detail->detail_id,
                'nama_barang' => $detail->nama_barang,
                'kategori_barang' => $detail->kategori_barang,
                'jumlah' => $detail->detail_jumlah,
                'satuan' => $detail->satuan,
                'unit_desc' => $detail->unit_desc,
                'vendor_rekomendasi_user' => $detail->vendor_rekomendasi_user,
                'harga_satuan' => (int) $detail->harga_satuan,
                'subtotal' => (int) $detail->detail_jumlah * (int) $detail->harga_satuan,
                'spesifikasi' => $detail->spesifikasi,
                'catatan' => $detail->catatan,
            ])->values(),
            'approval' => $this->approvalPengadaan->map(fn ($approval): array => [
                'approval_id' => $approval->approval_id,
                'level' => $approval->approval_level,
                'level_code' => $approval->levelCode(),
                'level_label' => $approval->levelLabel(),
                'status' => $approval->approval_status,
                'pemberi_keputusan' => $approval->user?->email,
                'catatan' => $approval->catatan,
                'perlu_approval_wr2' => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                    ? $this->requiresWr2Approval()
                    : (bool) $approval->perlu_approval_wr2,
                'diputuskan_pada' => $approval->diputuskan_pada?->toIso8601String(),
            ])->values(),
        ];
    }

    /**
     * Return the server-side action contract consumed by both Biro 2 pages.
     * The frontend may hide the action, but the service remains authoritative.
     *
     * @return array{can_decide: bool, role: string|null, decisions: array<int, string>}
     */
    /**
     * @param  array{required: bool, verified: bool, status: string|null, label: string|null, note: string|null}  $krtVerification
     * @return array{can_decide: bool, role: string|null, decisions: array<int, string>}
     */
    private function decisionMetadata(Request $request, string $status, array $krtVerification): array
    {
        $role = $request->user()?->role?->code();
        $decisionRole = match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => Role::UNIT_LOGISTIK_INVENTARIS,
            'menunggu_approval_kepala_biro_2' => Role::KEPALA_BIRO_2,
            'menunggu_approval_wr2' => Role::WAKIL_REKTOR_2,
            default => null,
        };
        $canDecide = $decisionRole !== null
            && ($role === Role::ADMIN || $role === $decisionRole)
            && (! $krtVerification['required'] || $krtVerification['verified']);

        return [
            'can_decide' => $canDecide,
            'role' => $decisionRole,
            'decisions' => $canDecide ? ['approve', 'tolak', 'revisi'] : [],
        ];
    }

    /**
     * @return array{required: bool, verified: bool, status: string|null, label: string|null, note: string|null}
     */
    private function krtVerificationMetadata(): array
    {
        if (! $this->requiresKrtDamageVerification()) {
            return [
                'required' => false,
                'verified' => true,
                'status' => null,
                'label' => null,
                'note' => null,
            ];
        }

        $report = $this->laporanKerusakan;
        $status = $report?->statusNormal();
        $latestVerification = $report?->verifikasiKerusakan
            ?->sortByDesc('verifikasi_id')
            ->first();
        $verified = $status === LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK
            && $latestVerification?->hasilNormal() === LaporanKerusakan::HASIL_RUSAK;

        return [
            'required' => true,
            'verified' => $verified,
            'status' => $status,
            'label' => match ($status) {
                LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK => 'Terverifikasi rusak oleh Unit KRT',
                LaporanKerusakan::STATUS_TIDAK_RUSAK => 'Unit KRT menyatakan barang tidak rusak',
                LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG => 'Perlu pengecekan ulang oleh Unit KRT',
                LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu verifikasi Unit KRT',
                null => 'Belum ada laporan kerusakan',
                default => 'Menunggu verifikasi Unit KRT',
            },
            'note' => $latestVerification?->catatan,
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => 'Menunggu Verifikasi',
            'menunggu_approval_kepala_biro_2' => 'Pending Kepala Biro',
            'menunggu_approval_wr2' => 'Pending WR2',
            'revisi_unit_pemohon' => 'Revisi Unit Pemohon',
            'disetujui', 'diproses_pembelian' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function pendingDi(string $status): string
    {
        return match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => 'Biro 2',
            'menunggu_approval_kepala_biro_2' => 'Kepala Biro 2',
            'menunggu_approval_wr2' => 'Wakil Rektor 2',
            'revisi_unit_pemohon' => $this->unit_pemohon ?: 'Unit Pemohon',
            'disetujui', 'diproses_pembelian' => 'Pembelian',
            default => '—',
        };
    }
}
