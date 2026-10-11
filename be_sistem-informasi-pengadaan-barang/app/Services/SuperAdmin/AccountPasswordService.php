<?php

namespace App\Services\SuperAdmin;

use App\Jobs\SendTemporaryPassword;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountPasswordService
{
    public function __construct(private PasswordDelivery $delivery, private DirectoryService $directory, private AuditLogService $audit) {}

    public function reset(User $actor, int $userId, string $delivery): array
    {
        if ($actor->user_id === $userId) {
            throw ValidationException::withMessages(['account' => 'Reset akun sendiri tidak tersedia pada kontrol akun.']);
        }
        if ($delivery === 'email') {
            $this->delivery->ensureConfigured();
        }

        return DB::transaction(function () use ($userId, $delivery): array {
            $user = User::query()->lockForUpdate()->findOrFail($userId);
            if ($delivery === 'email' && ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['delivery' => 'Akun belum memiliki alamat email yang valid. Gunakan penyerahan manual.']);
            }
            $password = $this->generatePassword();
            $token = (string) Str::uuid();
            $user->forceFill([
                'password' => $password,
                'password_reset_required' => true,
                'password_reset_at' => now(),
                'temporary_password_expires_at' => now()->addMinutes(max(1, (int) config('super_admin.temporary_password_ttl_minutes'))),
                'temporary_password_used_at' => null,
                'password_reset_token' => $token,
                'auth_version' => $user->auth_version + 1,
            ])->save();

            if ($delivery === 'email') {
                // Encrypted outbox entry shares the account transaction and database.
                // A worker cannot see this job until the transaction commits.
                Bus::dispatch((new SendTemporaryPassword($userId, $token, $password))->onConnection('database')->beforeCommit());
            }
            $this->audit->record([
                'module' => 'auth', 'action' => 'update', 'action_label' => 'mereset kata sandi akun',
                'reference' => $user->email, 'description' => 'Reset kata sandi akun melalui '.$delivery.'. Sesi sebelumnya dibatalkan dan akun wajib mengganti kata sandi.',
            ]);

            $result = ['account' => $this->directory->account($user), 'delivery' => $delivery, 'delivery_status' => $delivery === 'manual' ? 'ready' : 'queued'];
            if ($delivery === 'manual') {
                $result['temporary_password'] = $password;
            }

            return $result;
        }, 3);
    }

    private function generatePassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $password = '';
        for ($index = 0; $index < 8; $index++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }
}
