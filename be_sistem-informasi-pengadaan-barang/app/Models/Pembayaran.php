<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $primaryKey = 'pembayaran_id';

    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'nama_bank',
        'no_rekening',
        'pembayaran_jenis',
        'pembayaran_jumlah',
        'pembayaran_tgl',
        'pembayaran_status',
        'pembayaran_file',
    ];

    protected function casts(): array
    {
        return [
            'pembayaran_jumlah' => 'decimal:2',
            'pembayaran_tgl' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }
}
