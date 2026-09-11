<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthenticationService
{
    /**
     * Public registration is intentionally limited to the requester role.
     * Privileged roles are assigned by a seeder or an administrative flow.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerRequester(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $role = Role::query()->firstOrCreate([
                'role_name' => Role::displayNameFor(Role::UNIT_PEMOHON),
            ]);

            $user = User::query()->create([
                'role_id' => $role->role_id,
                'user_name' => $data['nama'],
                'nik' => $data['nik'],
                'unit_pemohon' => $data['unit'],
                'email' => $this->registrationEmail((string) $data['nik']),
                'password' => $data['password'],
            ]);

            return $user->load('role');
        });
    }

    public function login(string $nik, string $password): ?User
    {
        if (! auth()->attempt(['nik' => $nik, 'password' => $password])) {
            return null;
        }

        request()->session()->regenerate();

        return auth()->user()?->load('role');
    }

    private function registrationEmail(string $nik): string
    {
        $safeNik = Str::slug($nik, '-');
        $safeNik = $safeNik !== '' ? $safeNik : sha1($nik);

        return 'nik-'.$safeNik.'@registered.sip-ukdw.test';
    }
}
