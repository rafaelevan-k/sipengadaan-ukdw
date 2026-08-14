<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanPengadaan extends Model
{
    protected $table = 'permohonan_pengadaan';

    protected $primaryKey = 'permohonan_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'tgl_pengajuan',
        'alasan',
        'permohonan_status',
    ];

    protected function casts(): array
    {
        return [
            'tgl_pengajuan' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function detailBarangPengadaan(): HasMany
    {
        return $this->hasMany(DetailBarangPengadaan::class, 'permohonan_id', 'permohonan_id');
    }

    public function approvalPengadaan(): HasMany
    {
        return $this->hasMany(ApprovalPengadaan::class, 'permohonan_id', 'permohonan_id');
    }

    public function pembelian(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'permohonan_id', 'permohonan_id');
    }
}
