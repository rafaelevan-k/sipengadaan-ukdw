<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggaranUnit extends Model
{
    protected $table = 'anggaran_unit';

    protected $primaryKey = 'anggaran_id';

    protected $fillable = [
        'nama_unit',
        'tahun_anggaran',
        'total_anggaran',
        'total_permohonan',
        'total_disetujui',
        'realisasi_pembelian',
    ];

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'total_anggaran' => 'integer',
            'total_permohonan' => 'integer',
            'total_disetujui' => 'integer',
            'realisasi_pembelian' => 'integer',
        ];
    }

    public function sisaAnggaran(): int
    {
        return max(0, $this->total_anggaran - $this->realisasi_pembelian);
    }

    public function persentasePenggunaan(): float
    {
        if ($this->total_anggaran === 0) {
            return 0.0;
        }

        return round(($this->realisasi_pembelian / $this->total_anggaran) * 100, 2);
    }
}
