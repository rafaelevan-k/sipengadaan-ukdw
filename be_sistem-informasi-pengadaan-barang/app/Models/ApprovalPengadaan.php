<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalPengadaan extends Model
{
    /**
     * Level zero records the Biro 2 verification performed by Logistics.
     * Level one and two remain the Head of Bureau 2 and WR2 decisions.
     */
    public const LEVEL_VERIFIKASI_BIRO_2 = 0;

    public const LEVEL_KEPALA_BIRO_2 = 1;

    public const LEVEL_WAKIL_REKTOR_2 = 2;

    protected $table = 'approval_pengadaan';

    protected $primaryKey = 'approval_id';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'user_id',
        'approval_level',
        'approval_status',
        'catatan',
        'perlu_approval_wr2',
        'diputuskan_pada',
        'tanda_tangan_file',
    ];

    protected function casts(): array
    {
        return [
            'approval_level' => 'integer',
            'perlu_approval_wr2' => 'boolean',
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function permohonanPengadaan(): BelongsTo
    {
        return $this->belongsTo(PermohonanPengadaan::class, 'permohonan_id', 'permohonan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function levelCode(): string
    {
        return match ((int) $this->approval_level) {
            self::LEVEL_VERIFIKASI_BIRO_2 => 'verifikasi_biro_2',
            self::LEVEL_KEPALA_BIRO_2 => 'approval_kepala_biro_2',
            self::LEVEL_WAKIL_REKTOR_2 => 'approval_wr2',
            default => 'level_'.$this->approval_level,
        };
    }

    public function levelLabel(): string
    {
        return match ((int) $this->approval_level) {
            self::LEVEL_VERIFIKASI_BIRO_2 => 'Verifikasi Biro 2',
            self::LEVEL_KEPALA_BIRO_2 => 'Approval Kepala Biro 2',
            self::LEVEL_WAKIL_REKTOR_2 => 'Approval Wakil Rektor 2',
            default => 'Level '.$this->approval_level,
        };
    }
}
