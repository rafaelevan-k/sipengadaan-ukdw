<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKerusakan extends Model
{
    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_PERLU_PENGECEKAN_ULANG = 'perlu_pengecekan_ulang';

    public const STATUS_TERVERIFIKASI_RUSAK = 'terverifikasi_rusak';

    public const STATUS_TIDAK_RUSAK = 'tidak_rusak';

    public const HASIL_RUSAK = 'rusak';

    public const HASIL_TIDAK_RUSAK = 'tidak_rusak';

    public const HASIL_PERLU_PENGECEKAN_ULANG = 'perlu_pengecekan_ulang';

    public const URGENSI_RENDAH = 'rendah';

    public const URGENSI_NORMAL = 'normal';

    public const URGENSI_MENDESAK = 'mendesak';

    /**
     * @var array<int, string>
     */
    public const STATUS_AKTIF = [
        self::STATUS_MENUNGGU_VERIFIKASI,
        self::STATUS_PERLU_PENGECEKAN_ULANG,
    ];

    protected $table = 'laporan_kerusakan';

    protected $primaryKey = 'laporan_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'permohonan_id',
        'unit_pelapor',
        'nama_barang',
        'lokasi',
        'deskripsi',
        'tgl_lapor',
        'urgensi',
        'foto_file',
        'laporan_status',
        'diteruskan_ke_krt_at',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lapor' => 'date',
            'diteruskan_ke_krt_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function permohonanPengadaan(): BelongsTo
    {
        return $this->belongsTo(PermohonanPengadaan::class, 'permohonan_id', 'permohonan_id');
    }

    public function verifikasiKerusakan(): HasMany
    {
        return $this->hasMany(VerifikasiKerusakan::class, 'laporan_id', 'laporan_id');
    }

    public function statusNormal(): string
    {
        return match (strtolower(trim((string) $this->laporan_status))) {
            'menunggu verifikasi', 'menunggu_verifikasi' => self::STATUS_MENUNGGU_VERIFIKASI,
            'perlu pengecekan ulang', 'perlu_pengecekan_ulang' => self::STATUS_PERLU_PENGECEKAN_ULANG,
            'terverifikasi rusak', 'terverifikasi_rusak', 'rusak' => self::STATUS_TERVERIFIKASI_RUSAK,
            'tidak rusak', 'tidak_rusak' => self::STATUS_TIDAK_RUSAK,
            // Data lama dengan status ini dinormalisasi melalui migrasi. Tetap
            // dipetakan agar instalasi yang belum dimigrasikan tidak menampilkan
            // status kelima kepada pengguna.
            'ditutup' => self::STATUS_TIDAK_RUSAK,
            default => strtolower(trim((string) $this->laporan_status)),
        };
    }

    public function urgensiNormal(): string
    {
        $urgency = strtolower(trim((string) $this->urgensi));

        return in_array($urgency, [
            self::URGENSI_RENDAH,
            self::URGENSI_NORMAL,
            self::URGENSI_MENDESAK,
        ], true) ? $urgency : self::URGENSI_NORMAL;
    }
}
