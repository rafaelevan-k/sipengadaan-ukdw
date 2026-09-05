<?php

namespace App\Http\Resources;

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

        return [
            'permohonan_id' => $this->permohonan_id,
            'id' => $this->kodePermohonan(),
            'user_id' => $this->user_id,
            'pengaju' => $this->user?->user_name,
            'unit' => $this->unit_pemohon ?: $this->user?->user_name ?: '—',
            'tanggal' => $this->tgl_pengajuan->locale('id')->translatedFormat('j M Y'),
            'tanggal_iso' => $this->tgl_pengajuan->toDateString(),
            'barang' => $mainItem?->nama_barang ?? '—',
            'qty' => $mainItem ? $mainItem->detail_jumlah.' Unit' : '—',
            'alasan' => $this->alasan,
            'catatan' => $this->catatan,
            'anggaran' => 'Rp '.number_format((int) $this->estimasi_anggaran, 0, ',', '.'),
            'estimasi_anggaran' => (int) $this->estimasi_anggaran,
            'lampiran_file' => $this->lampiran_file,
            'lampiran_url' => $this->lampiran_file
                ? '/api/v1/permohonan-pengadaan/'.$this->permohonan_id.'/lampiran'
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
            'detail_barang' => $this->detailBarangPengadaan->map(fn ($detail): array => [
                'detail_id' => $detail->detail_id,
                'nama_barang' => $detail->nama_barang,
                'jumlah' => $detail->detail_jumlah,
                'satuan' => $detail->satuan,
                'harga_satuan' => (int) $detail->harga_satuan,
                'spesifikasi' => $detail->spesifikasi,
                'catatan' => $detail->catatan,
            ])->values(),
            'approval' => $this->approvalPengadaan->map(fn ($approval): array => [
                'approval_id' => $approval->approval_id,
                'level' => $approval->approval_level,
                'status' => $approval->approval_status,
                'pemberi_keputusan' => $approval->user?->user_name,
                'catatan' => $approval->catatan,
                'perlu_approval_wr2' => $approval->perlu_approval_wr2,
                'diputuskan_pada' => $approval->diputuskan_pada?->toIso8601String(),
            ])->values(),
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
