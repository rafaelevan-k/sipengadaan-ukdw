<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailBarangPengadaan extends Model
{
    protected $table = 'detail_barang_pengadaan';

    protected $primaryKey = 'detail_id';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'nama_barang',
        'kategori_barang',
        'detail_jumlah',
        'unit_desc',
        'vendor_rekomendasi_user',
        'satuan',
        'harga_satuan',
        'spesifikasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'detail_jumlah' => 'integer',
            'harga_satuan' => 'integer',
        ];
    }

    public function permohonanPengadaan(): BelongsTo
    {
        return $this->belongsTo(PermohonanPengadaan::class, 'permohonan_id', 'permohonan_id');
    }
}
