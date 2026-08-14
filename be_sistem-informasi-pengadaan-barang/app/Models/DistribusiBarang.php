<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribusiBarang extends Model
{
    protected $table = 'distribusi_barang';

    protected $primaryKey = 'distribusi_id';

    public $timestamps = false;

    protected $fillable = [
        'pembelian_id',
        'distribusi_tgl',
        'penerima',
        'distribusi_status',
    ];

    protected function casts(): array
    {
        return [
            'distribusi_tgl' => 'date',
        ];
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id', 'pembelian_id');
    }
}
