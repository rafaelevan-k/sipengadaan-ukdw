<?php

namespace App\Services\SuperAdmin;

use Illuminate\Validation\ValidationException;

class PasswordDelivery
{
    public function ensureConfigured(): void
    {
        if (! $this->canDeliver((string) config('mail.default')) ||
            (config('queue.connections.database.connection') ?? config('database.default')) !== config('database.default')) {
            throw ValidationException::withMessages([
                'delivery' => 'Pengiriman email belum dikonfigurasi. Gunakan penyerahan manual atau atur mailer SMTP dan antrean database pada koneksi aplikasi. Mailer log/array tidak boleh digunakan untuk kata sandi.',
            ]);
        }
    }

    private function canDeliver(string $name, array $visited = []): bool
    {
        if (in_array($name, $visited, true)) {
            return false;
        }
        $mailer = config('mail.mailers.'.$name, []);
        $transport = $mailer['transport'] ?? '';
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $mailer['mailers'] ?? [];

            return $children !== [] && collect($children)->every(fn (string $child): bool => $this->canDeliver($child, [...$visited, $name]));
        }

        return in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true);
    }
}
