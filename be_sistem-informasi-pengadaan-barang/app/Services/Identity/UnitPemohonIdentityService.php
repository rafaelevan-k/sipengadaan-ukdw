<?php

namespace App\Services\Identity;

use App\Models\Role;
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

        // Legacy selector fallback is retained for direct service/fixture calls.
        // Protected HTTP routes always resolve the authenticated session first.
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

        if ($user->role?->code() !== Role::UNIT_PEMOHON) {
            throw new DomainException('Akun tidak memiliki role Unit Pemohon.');
        }

        return $user;
    }

    /**
     * Resolve an actor that is allowed to submit a procurement request. WR2
     * may submit as a normal requester, but its request must still pass the
     * regular Biro 2 and WR2 approval flow.
     *
     * @param  array<string, int|string|null>  $filters
     */
    public function requireRequester(array $filters = []): User
    {
        $user = $this->resolve($filters);

        if ($user === null) {
            throw new DomainException('Akun pengaju tidak ditemukan.');
        }

        if ($user->role?->code() !== Role::WAKIL_REKTOR_2 && blank($user->unit_pemohon)) {
            throw new DomainException('Akun belum terhubung ke satu unit pemohon.');
        }

        if (! in_array($user->role?->code(), [Role::UNIT_PEMOHON, Role::WAKIL_REKTOR_2], true)) {
            throw new DomainException('Role akun tidak dapat membuat permohonan pengadaan.');
        }

        return $user;
    }
}
