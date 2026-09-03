<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiKerusakan extends Model
{
    protected $table = 'verifikasi_kerusakan';

    protected $primaryKey = 'verifikasi_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'laporan_id',
        'hasil',
        'catatan',
        'verifikasi_tgl',
    ];

    protected function casts(): array
    {
        return [
            'verifikasi_tgl' => 'date',
        ];
    }

    public function hasilNormal(): string
    {
        return match (strtolower(trim((string) $this->hasil))) {
            'rusak', 'terverifikasi rusak', 'terverifikasi_rusak' => 'rusak',
            'tidak rusak', 'tidak_rusak' => 'tidak_rusak',
            'perlu pengecekan ulang', 'perlu_pengecekan_ulang' => 'perlu_pengecekan_ulang',
            default => strtolower(trim((string) $this->hasil)),
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function laporanKerusakan(): BelongsTo
    {
        return $this->belongsTo(LaporanKerusakan::class, 'laporan_id', 'laporan_id');
    }
}
