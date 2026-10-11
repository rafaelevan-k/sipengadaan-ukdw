<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'unit_pemohon',
        'unit_id',
        'email',
        'password',
        'tanda_tangan_file',
        'tanda_tangan_diperbarui_pada',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'password_reset_token',
        'auth_version',
        'temporary_password_expires_at',
        'temporary_password_used_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'password' => 'hashed',
            'tanda_tangan_diperbarui_pada' => 'datetime',
            'unit_id' => 'integer',
            'auth_version' => 'integer',
            'password_reset_required' => 'boolean',
            'password_reset_at' => 'datetime',
            'temporary_password_expires_at' => 'datetime',
            'temporary_password_used_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'unit_id', 'role_id');
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->isDirty('unit_pemohon') && ! $user->isDirty('unit_id')) {
                $unit = Role::resolveUnit($user->unit_pemohon);
                $user->unit_id = $unit?->role_id;
                if ($unit !== null) {
                    $user->unit_pemohon = $unit->kode_unit;
                }
            }
        });
    }

    public function permohonanPengadaan(): HasMany
    {
        return $this->hasMany(PermohonanPengadaan::class, 'user_id', 'user_id');
    }

    public function approvalPengadaan(): HasMany
    {
        return $this->hasMany(ApprovalPengadaan::class, 'user_id', 'user_id');
    }

    public function laporanKerusakan(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'user_id', 'user_id');
    }

    public function verifikasiKerusakan(): HasMany
    {
        return $this->hasMany(VerifikasiKerusakan::class, 'user_id', 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id', 'user_id');
    }
}
