<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
                'unit_pemohon' => $data['unit'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $user->load('role');
        });
    }

    public function login(string $email, string $password): ?User
    {
        if (! auth()->attempt(['email' => $email, 'password' => $password])) {
            return null;
        }

        request()->session()->regenerate();

        return auth()->user()?->load('role');
    }
}
