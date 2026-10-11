<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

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
            $unit = Role::query()->unit()->aktif()->where('kode_unit', $data['unit'])->lockForUpdate()->first();
            if ($unit === null || User::query()->where(function ($query) use ($unit): void {
                $query->where('unit_id', $unit->role_id)->orWhereIn('unit_pemohon', $unit->unitValues());
            })->exists()) {
                throw ValidationException::withMessages(['unit' => 'Unit tidak tersedia atau sudah memiliki akun terdaftar.']);
            }
            $role = Role::query()->firstOrCreate([
                'role_name' => Role::displayNameFor(Role::UNIT_PEMOHON),
            ]);

            $user = User::query()->create([
                'role_id' => $role->role_id,
                'unit_pemohon' => $data['unit'],
                'unit_id' => $unit->role_id,
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            return $user->load('role');
        });
    }

    public function login(string $email, #[\SensitiveParameter] string $password): ?User
    {
        return DB::transaction(function () use ($email, $password): ?User {
            $user = User::query()->where('email', $email)->lockForUpdate()->first();
            if ($user === null || ! Hash::check($password, $user->password)) {
                return null;
            }
            if ($user->password_reset_required) {
                if ($user->temporary_password_used_at !== null || $user->temporary_password_expires_at === null || $user->temporary_password_expires_at->isPast()) {
                    return null;
                }
                // Consume exactly once under the same row lock used by reset.
                $user->forceFill(['temporary_password_used_at' => now()])->save();
            }
            auth()->guard('web')->login($user);
            request()->session()->regenerate();
            request()->session()->put('auth_version', $user->auth_version);
            if ($user->password_reset_required) {
                request()->session()->put('password_reset_session', $user->password_reset_token);
            } else {
                request()->session()->forget('password_reset_session');
            }

            return $user->load('role');
        }, 3);
    }

    public function changePassword(Request $request, #[\SensitiveParameter] array $data): User
    {
        $user = DB::transaction(function () use ($request, $data): User {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->user_id);
            if ($request->session()->get('auth_version') !== $user->auth_version) {
                abort(401, 'Sesi telah dibatalkan. Silakan login kembali.');
            }
            if ($user->password_reset_required) {
                if ($request->session()->get('password_reset_session') !== $user->password_reset_token || $user->temporary_password_used_at === null || $user->temporary_password_expires_at === null || $user->temporary_password_expires_at->isPast()) {
                    abort(401, 'Sesi pemulihan telah berakhir. Hubungi Super Admin untuk reset ulang.');
                }
            } elseif (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
            }
            if (Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages(['password' => 'Kata sandi baru harus berbeda dari kata sandi sebelumnya.']);
            }
            $user->forceFill([
                'password' => $data['password'], 'password_reset_required' => false,
                'temporary_password_expires_at' => null, 'temporary_password_used_at' => null,
                'password_reset_token' => null, 'auth_version' => $user->auth_version + 1,
            ])->save();

            return $user;
        }, 3);
        auth()->guard('web')->setUser($user);
        $request->session()->regenerate();
        $request->session()->put('auth_version', $user->auth_version);
        $request->session()->forget('password_reset_session');

        return $user->load('role');
    }
}
