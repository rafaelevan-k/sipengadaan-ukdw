<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Role extends Model
{
    public const SUPER_ADMIN = 'super_admin';

    public const KEPALA_BIRO_2 = 'kepala_biro_2';

    public const UNIT_LOGISTIK_INVENTARIS = 'unit_logistik_inventaris';

    public const UNIT_KASIR = 'unit_kasir';

    public const WAKIL_REKTOR_2 = 'wakil_rektor_2';

    public const UNIT_KRT = 'unit_krt';

    public const UNIT_PEMOHON = 'unit_pemohon';

    public const ADMIN = 'admin';

    /**
     * @var array<string, string>
     */
    private const DISPLAY_NAMES = [
        self::SUPER_ADMIN => 'Super Admin',
        self::KEPALA_BIRO_2 => 'Kepala Biro 2',
        self::UNIT_LOGISTIK_INVENTARIS => 'Unit Logistik & Inventaris',
        self::UNIT_KASIR => 'Unit Kasir',
        self::WAKIL_REKTOR_2 => 'Wakil Rektor 2',
        self::UNIT_KRT => 'Unit KRT',
        self::UNIT_PEMOHON => 'Unit Pemohon',
        self::ADMIN => 'Admin',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const PERMISSIONS = [
        self::SUPER_ADMIN => [
            'account.view',
            'account.password.reset',
            'unit.manage',
        ],
        self::KEPALA_BIRO_2 => [
            'dashboard.biro2.view',
            'procurement.incoming.view',
            'procurement.approve',
            'procurement.pipeline.view',
            'budget.manage',
            'purchase.manage',
            'supplier.manage',
            'invoice.manage',
            'invoice.upload',
            'payment.manage',
            'distribution.manage',
            'damage.view',
            'damage.forward',
            'audit.view',
            'report.view',
            'history.view',
        ],
        self::UNIT_LOGISTIK_INVENTARIS => [
            'dashboard.biro2.view',
            'procurement.incoming.view',
            'procurement.verify',
            'procurement.pipeline.view',
            'purchase.manage',
            'supplier.manage',
            'invoice.manage',
            'invoice.upload',
            'distribution.manage',
            'damage.view',
            'damage.forward',
            'history.view',
        ],
        self::UNIT_KASIR => [
            'dashboard.kasir.view',
            'invoice.view',
            'invoice.upload',
            'payment.manage',
            'payment.history.view',
        ],
        self::WAKIL_REKTOR_2 => [
            'dashboard.wr2.view',
            'procurement.create',
            'procurement.own.view',
            'procurement.approve.final',
            'report.view',
            'history.view',
        ],
        self::UNIT_KRT => [
            'dashboard.krt.view',
            'damage.view',
            'damage.verify',
            'verification.history.view',
        ],
        self::UNIT_PEMOHON => [
            'dashboard.unit_pemohon.view',
            'procurement.create',
            'procurement.own.view',
            'damage.create',
            'distribution.own.view',
            'distribution.own.confirm',
        ],
        self::ADMIN => ['*'],
    ];

    use HasFactory;

    protected $table = 'role';

    protected $primaryKey = 'role_id';

    public $timestamps = false;

    protected $fillable = [
        'role_name',
        'kode_unit',
        'urutan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'unit_aliases' => 'array',
            'merged_into_id' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id', 'role_id');
    }

    protected static function booted(): void
    {
        static::creating(function (Role $role): void {
            $role->access_code ??= $role->code();
        });
    }

    /** @return array<int, string> */
    public function unitValues(): array
    {
        return array_values(array_unique(array_filter([
            $this->kode_unit,
            $this->role_name,
            ...($this->unit_aliases ?? []),
        ])));
    }

    public static function resolveUnit(?string $value, bool $includeMerged = false): ?self
    {
        $key = mb_strtolower(trim((string) $value));
        if ($key === '') {
            return null;
        }
        $unit = static::query()->unit()->get()->first(fn (self $unit): bool => in_array($key, array_map(fn (string $alias): string => mb_strtolower(trim($alias)), $unit->unitValues()), true)
        );
        if (! $includeMerged && $unit?->merged_into_id !== null) {
            return static::query()->unit()->aktif()->find($unit->merged_into_id);
        }

        return $includeMerged || $unit?->aktif ? $unit : null;
    }

    public function scopeUnit(Builder $query): Builder
    {
        return $query->whereNotNull('kode_unit');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public static function displayNameFor(string $code): string
    {
        return self::DISPLAY_NAMES[$code] ?? $code;
    }

    public static function labelForUnit(?string $unit): ?string
    {
        $value = trim((string) $unit);

        if ($value === '') {
            return null;
        }

        return self::resolveUnit($value, true)?->role_name;
    }

    public function code(): string
    {
        if (filled($this->access_code)) {
            return $this->access_code;
        }
        $name = strtolower(trim((string) $this->role_name));
        $name = str_replace(['_', '-'], ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name) ?: $name;
        $name = str_replace('&', 'dan', $name);
        $name = preg_replace('/\s+/', ' ', $name) ?: $name;

        return match ($name) {
            'super admin', 'superadmin', 'super administrator' => self::SUPER_ADMIN,
            'admin', 'administrator' => self::ADMIN,
            'kepala', 'kepala biro', 'kepala biro 2' => self::KEPALA_BIRO_2,
            'logistik', 'unit logistik', 'unit logistik inventaris',
            'unit logistik inventaris biro 2', 'unit logistik dan inventaris',
            'unit logistik dan inventaris biro 2' => self::UNIT_LOGISTIK_INVENTARIS,
            'kasir', 'unit kasir', 'unit kasir biro 2' => self::UNIT_KASIR,
            'wr2', 'wakil rektor', 'wakil rektor 2' => self::WAKIL_REKTOR_2,
            'krt', 'unit krt', 'unit kerumahtanggaan' => self::UNIT_KRT,
            'pemohon', 'unit pemohon' => self::UNIT_PEMOHON,
            default => Str::slug((string) $this->role_name, '_'),
        };
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return self::PERMISSIONS[$this->code()] ?? [];
    }

    public function hasPermission(string $permission): bool
    {
        return in_array('*', $this->permissions(), true)
            || in_array($permission, $this->permissions(), true);
    }
}
