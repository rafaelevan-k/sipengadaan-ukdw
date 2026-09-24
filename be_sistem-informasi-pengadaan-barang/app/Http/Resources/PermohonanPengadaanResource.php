<?php

namespace App\Http\Resources;

use App\Models\ApprovalPengadaan;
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
        $mainItem = $this->detailBarangPengadaan->first();
        $sla = $this->ringkasanSla();
        $status = $this->statusNormal();
        $decision = $this->decisionMetadata($request, $status);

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
            'pendingDi' => $this->pendingDi($status),
            'sla' => $sla['label'],
            'slaOverdue' => $sla['overdue'],
            'sla_hari' => $this->slaHari(),
            'sla_deadline' => $sla['deadline'],
            'sla_sisa_hari' => $sla['days_remaining'],
            'can_decide' => $decision['can_decide'],
            'decision_role' => $decision['role'],
            'available_decisions' => $decision['decisions'],
            'detail_barang' => $this->detailBarangPengadaan->map(fn ($detail): array => [
                'detail_id' => $detail->detail_id,
                'nama_barang' => $detail->nama_barang,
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
    private function decisionMetadata(Request $request, string $status): array
    {
        $role = $request->user()?->role?->code();
        $decisionRole = match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => Role::UNIT_LOGISTIK_INVENTARIS,
            'menunggu_approval_kepala_biro_2' => Role::KEPALA_BIRO_2,
            'menunggu_approval_wr2' => Role::WAKIL_REKTOR_2,
            default => null,
        };
        $canDecide = $decisionRole !== null
            && ($role === Role::ADMIN || $role === $decisionRole);

        return [
            'can_decide' => $canDecide,
            'role' => $decisionRole,
            'decisions' => $canDecide ? ['approve', 'tolak', 'revisi'] : [],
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
