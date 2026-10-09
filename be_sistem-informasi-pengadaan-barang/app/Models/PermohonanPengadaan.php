<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PermohonanPengadaan extends Model
{
    public const ALASAN_PENGGANTIAN_BARANG_RUSAK = 'Penggantian barang rusak';

    public const PRIORITAS_RENDAH = 'rendah';

    public const PRIORITAS_SEDANG = 'sedang';

    public const PRIORITAS_TINGGI = 'tinggi';

    public const SLA_HARI = [
        self::PRIORITAS_RENDAH => 7,
        self::PRIORITAS_SEDANG => 5,
        self::PRIORITAS_TINGGI => 2,
    ];

    /**
     * A request above this amount needs the additional WR2 approval stage.
     * The comparison is intentionally strict: exactly Rp100.000.000 does
     * not require WR2 approval.
     */
    public const WR2_APPROVAL_THRESHOLD = 100_000_000;

    public const STATUS_AKTIF_SLA = [
        'diajukan',
        'menunggu_verifikasi_biro_2',
        'menunggu_approval_kepala_biro_2',
        'menunggu_approval_wr2',
    ];

    protected $table = 'permohonan_pengadaan';

    protected $primaryKey = 'permohonan_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama_pengaju',
        'unit_pemohon',
        'tgl_pengajuan',
        'alasan',
        'nomor_tor_kas_bon_permintaan',
        'tanggal_tor_kas_bon_permintaan',
        'kode_budget_coa',
        'nama_kegiatan',
        'tanggal_dibutuhkan',
        'tujuan_pengiriman',
        'catatan',
        'estimasi_anggaran',
        'prioritas',
        'permohonan_status',
        'lampiran_file',
        'surat_permintaan_pembelian_file',
        'tanda_tangan_pemohon_file',
    ];

    protected function casts(): array
    {
        return [
            'tgl_pengajuan' => 'date',
            'tanggal_tor_kas_bon_permintaan' => 'date',
            'tanggal_dibutuhkan' => 'date',
            'estimasi_anggaran' => 'integer',
        ];
    }

    public function kodePermohonan(): string
    {
        $year = $this->tgl_pengajuan?->format('Y') ?? now()->format('Y');

        return sprintf('PRM-%s-%04d', $year, $this->permohonan_id);
    }

    public function nomorSuratPermintaanPembelian(): string
    {
        $year = $this->tgl_pengajuan?->format('Y') ?? now()->format('Y');

        return sprintf('PP/%s/%04d', $year, $this->permohonan_id);
    }

    public function rolePengaju(): string
    {
        return Role::labelForUnit($this->unit_pemohon ?: $this->user?->unit_pemohon)
            ?? $this->user?->role?->role_name
            ?? 'Unit Pemohon';
    }

    public static function prioritasDariTanggalKebutuhan(
        CarbonInterface|string|null $tanggalDibutuhkan,
        ?CarbonInterface $today = null
    ): string {
        if (blank($tanggalDibutuhkan)) {
            return self::PRIORITAS_RENDAH;
        }

        $neededDate = $tanggalDibutuhkan instanceof CarbonInterface
            ? CarbonImmutable::instance($tanggalDibutuhkan)
            : CarbonImmutable::parse($tanggalDibutuhkan);
        $referenceDate = CarbonImmutable::instance($today ?? now('Asia/Jakarta'))->startOfDay();
        $daysUntilNeeded = (int) $referenceDate->diffInDays($neededDate->startOfDay(), false);

        return match (true) {
            $daysUntilNeeded <= self::SLA_HARI[self::PRIORITAS_TINGGI] => self::PRIORITAS_TINGGI,
            $daysUntilNeeded <= self::SLA_HARI[self::PRIORITAS_SEDANG] => self::PRIORITAS_SEDANG,
            default => self::PRIORITAS_RENDAH,
        };
    }

    public function prioritasNormal(): string
    {
        $priority = strtolower(trim((string) $this->prioritas));

        return array_key_exists($priority, self::SLA_HARI)
            ? $priority
            : self::PRIORITAS_RENDAH;
    }

    public function slaHari(): int
    {
        return self::SLA_HARI[$this->prioritasNormal()];
    }

    public function requiresWr2Approval(): bool
    {
        return (int) $this->estimasi_anggaran > self::WR2_APPROVAL_THRESHOLD;
    }

    public function slaDeadline(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->tgl_pengajuan)->startOfDay()->addDays($this->slaHari());
    }

    public function statusNormal(): string
    {
        return match (strtolower(trim((string) $this->permohonan_status))) {
            'diajukan' => 'diajukan',
            'menunggu verifikasi', 'menunggu verifikasi biro 2', 'menunggu_verifikasi_biro_2' => 'menunggu_verifikasi_biro_2',
            'pending kepala biro', 'pending kepala biro 2', 'menunggu_approval_kepala_biro_2' => 'menunggu_approval_kepala_biro_2',
            'pending wr2', 'menunggu_approval_wr2' => 'menunggu_approval_wr2',
            'revisi', 'revisi unit pemohon', 'revisi_unit_pemohon' => 'revisi_unit_pemohon',
            'disetujui' => 'disetujui',
            'ditolak' => 'ditolak',
            'diproses pembelian', 'diproses_pembelian' => 'diproses_pembelian',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => strtolower(trim((string) $this->permohonan_status)),
        };
    }

    /**
     * Only replacement requests caused by a damaged item need the KRT's
     * physical-condition verification before Biro 2 can decide.
     */
    public function requiresKrtDamageVerification(): bool
    {
        return strcasecmp(
            trim((string) $this->alasan),
            self::ALASAN_PENGGANTIAN_BARANG_RUSAK
        ) === 0;
    }

    public function slaAktif(): bool
    {
        return in_array($this->statusNormal(), self::STATUS_AKTIF_SLA, true);
    }

    /**
     * @return array{deadline: string, days_remaining: int|null, overdue: bool, label: string}
     */
    public function ringkasanSla(?CarbonInterface $today = null): array
    {
        $deadline = $this->slaDeadline();

        if (! $this->slaAktif()) {
            return [
                'deadline' => $deadline->toDateString(),
                'days_remaining' => null,
                'overdue' => false,
                'label' => $this->statusNormal() === 'revisi_unit_pemohon' ? 'Menunggu revisi' : '—',
            ];
        }

        $reference = CarbonImmutable::instance($today ?? now())->startOfDay();
        $daysRemaining = (int) $reference->diffInDays($deadline, false);

        return [
            'deadline' => $deadline->toDateString(),
            'days_remaining' => $daysRemaining,
            'overdue' => $daysRemaining < 0,
            'label' => match (true) {
                $daysRemaining < 0 => 'Melewati SLA '.abs($daysRemaining).' hari',
                $daysRemaining === 0 => 'Jatuh tempo hari ini',
                default => $daysRemaining.' hari tersisa',
            },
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

    public function laporanKerusakan(): HasOne
    {
        return $this->hasOne(LaporanKerusakan::class, 'permohonan_id', 'permohonan_id');
    }
}
