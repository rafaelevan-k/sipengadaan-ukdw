<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $table = 'invoice';

    protected $primaryKey = 'invoice_id';

    public $timestamps = false;

    protected $fillable = [
        'pembelian_id',
        'invoice_nomor',
        'tgl',
        'tgl_jatuh_tempo',
        'total',
        'invoice_file',
    ];

    protected function casts(): array
    {
        return [
            'tgl' => 'date',
            'tgl_jatuh_tempo' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id', 'pembelian_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'invoice_id', 'invoice_id');
    }
}
