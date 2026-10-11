<?php

namespace App\Jobs;

use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use App\Services\SuperAdmin\PasswordDelivery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendTemporaryPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public array $backoff = [30, 120];

    public function __construct(public int $userId, private string $resetToken, #[\SensitiveParameter] private string $temporaryPassword) {}

    public function handle(PasswordDelivery $delivery): void
    {
        $delivery->ensureConfigured();
        DB::transaction(function (): void {
            $user = User::query()->lockForUpdate()->find($this->userId);
            if ($user === null || ! $user->password_reset_required ||
                $user->password_reset_token !== $this->resetToken ||
                $user->temporary_password_used_at !== null ||
                $user->temporary_password_expires_at === null || $user->temporary_password_expires_at->isPast()) {
                return;
            }

            Mail::to($user->email)->send(new TemporaryPasswordMail($this->temporaryPassword, $user->temporary_password_expires_at->toIso8601String()));
        });
    }
}
