<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembelian extends Model
{
    protected $table = 'pembelian';

    protected $primaryKey = 'pembelian_id';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'supplier_id',
        'tgl_pesan',
        'pembelian_status',
    ];

    protected function casts(): array
    {
        return [
            'tgl_pesan' => 'date',
        ];
    }

    public function permohonanPengadaan(): BelongsTo
    {
        return $this->belongsTo(PermohonanPengadaan::class, 'permohonan_id', 'permohonan_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function invoice(): HasMany
    {
        return $this->hasMany(Invoice::class, 'pembelian_id', 'pembelian_id');
    }

    public function distribusiBarang(): HasMany
    {
        return $this->hasMany(DistribusiBarang::class, 'pembelian_id', 'pembelian_id');
    }
}
