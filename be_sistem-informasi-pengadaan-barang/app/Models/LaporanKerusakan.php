<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKerusakan extends Model
{
    protected $table = 'laporan_kerusakan';

    protected $primaryKey = 'laporan_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama_barang',
        'deskripsi',
        'tgl_lapor',
        'laporan_status',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lapor' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function verifikasiKerusakan(): HasMany
    {
        return $this->hasMany(VerifikasiKerusakan::class, 'laporan_id', 'laporan_id');
    }
}
