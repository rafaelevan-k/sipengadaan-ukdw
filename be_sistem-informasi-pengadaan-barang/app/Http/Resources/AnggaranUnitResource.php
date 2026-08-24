<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnggaranUnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'anggaran_id' => $this->anggaran_id,
            'nama_unit' => $this->nama_unit,
            'tahun_anggaran' => $this->tahun_anggaran,
            'total_anggaran' => $this->total_anggaran,
            'total_permohonan' => $this->total_permohonan,
            'total_disetujui' => $this->total_disetujui,
            'realisasi_pembelian' => $this->realisasi_pembelian,
            'sisa_anggaran' => $this->sisaAnggaran(),
            'persentase_penggunaan' => $this->persentasePenggunaan(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
