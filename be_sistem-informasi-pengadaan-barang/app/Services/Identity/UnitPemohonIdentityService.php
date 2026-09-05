<?php

namespace App\Services\Identity;

use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Builder;

class UnitPemohonIdentityService
{
    public const DEMO_USER_EMAIL = 'pemohon.fti@demo.sip-ukdw.test';

    /**
     * @param  array<string, int|string|null>  $filters
     */
    public function resolve(array $filters = []): ?User
    {
        $authenticatedUser = auth()->user();

        if ($authenticatedUser instanceof User) {
            return $authenticatedUser;
        }

        if (isset($filters['user_id'])) {
            return User::query()->findOrFail((int) $filters['user_id']);
        }

        if (filled($filters['email'] ?? null)) {
            return User::query()
                ->where('email', (string) $filters['email'])
                ->firstOrFail();
        }

        // Auth/RBAC is intentionally still mock-based. This fallback is limited
        // to the seeded FTI account until the real auth identity is available.
        return User::query()
            ->where('email', self::DEMO_USER_EMAIL)
            ->first()
            ?? User::query()
                ->whereHas('role', fn (Builder $query) => $query->where('role_name', 'Unit Pemohon'))
                ->first();
    }

    /**
     * @param  array<string, int|string|null>  $filters
     */
    public function requireUnitPemohon(array $filters = []): User
    {
        $user = $this->resolve($filters);

        if ($user === null) {
            throw new DomainException('Akun Unit Pemohon tidak ditemukan.');
        }

        if (blank($user->unit_pemohon)) {
            throw new DomainException('Akun belum terhubung ke satu unit pemohon.');
        }

        if ($user->role?->role_name !== 'Unit Pemohon') {
            throw new DomainException('Akun tidak memiliki role Unit Pemohon.');
        }

        return $user;
    }
}
