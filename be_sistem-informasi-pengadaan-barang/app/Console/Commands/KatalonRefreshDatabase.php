<?php

namespace App\Console\Commands;

use Database\Seeders\KatalonTestingSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

/**
 * Menyiapkan ulang database khusus Black Box Testing (Katalon Studio).
 *
 *   php artisan katalon:refresh-db --env=katalon
 *
 * Pengaman: perintah menolak berjalan jika environment bukan "katalon", file
 * .env.katalon tidak ada, nama database tidak mengandung "katalon", atau nama
 * database sama dengan database development di file .env.
 */
class KatalonRefreshDatabase extends Command
{
    protected $signature = 'katalon:refresh-db
        {--no-seed : Hanya migrate:fresh tanpa data seeder}';

    protected $description = 'Membuat & mengisi ulang database testing Katalon (terpisah dari database development)';

    public function handle(): int
    {
        $database = (string) config('database.connections.mysql.database');

        if (! $this->isSafeTarget($database)) {
            return self::FAILURE;
        }

        $this->components->info("Database testing: {$database}");

        if (! $this->createDatabase($database)) {
            return self::FAILURE;
        }

        // File upload testing juga dikosongkan agar setiap run dimulai bersih.
        foreach (['filesystems.disks.local.root', 'filesystems.disks.public.root'] as $key) {
            $root = (string) config($key);
            if (str_contains(str_replace('\\', '/', $root), '/katalon/')) {
                File::deleteDirectory($root);
                File::ensureDirectoryExists($root);
            }
        }

        $options = ['--force' => true];
        if (! $this->option('no-seed')) {
            $options['--seeder'] = KatalonTestingSeeder::class;
        }

        return $this->call('migrate:fresh', $options);
    }

    private function isSafeTarget(string $database): bool
    {
        $envFile = base_path('.env.katalon');
        $developmentDatabase = $this->developmentDatabase();

        $problems = array_filter([
            ! app()->environment('katalon') ? 'Environment aktif bukan "katalon". Tambahkan opsi --env=katalon.' : null,
            ! is_file($envFile) ? 'File .env.katalon belum ada (salin dari .env.katalon.example).' : null,
            config('database.default') !== 'mysql' ? 'Koneksi database testing harus mysql.' : null,
            ! str_contains(strtolower($database), 'katalon') ? "Nama database '{$database}' tidak mengandung 'katalon'." : null,
            $developmentDatabase !== null && strcasecmp($developmentDatabase, $database) === 0
                ? "Database '{$database}' sama dengan database development di .env." : null,
        ]);

        foreach ($problems as $problem) {
            $this->components->error($problem);
        }

        return $problems === [];
    }

    private function developmentDatabase(): ?string
    {
        $env = base_path('.env');
        if (! is_file($env)) {
            return null;
        }

        return preg_match('/^DB_DATABASE=(.*)$/m', (string) file_get_contents($env), $m)
            ? trim($m[1], " \t\"'\r")
            : null;
    }

    private function createDatabase(string $database): bool
    {
        $c = config('database.connections.mysql');

        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s', $c['host'], $c['port']),
                $c['username'],
                $c['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
                str_replace('`', '', $database),
                $c['charset'] ?? 'utf8mb4',
                $c['collation'] ?? 'utf8mb4_unicode_ci'
            ));
        } catch (Throwable $e) {
            $this->components->error('Tidak dapat terhubung/membuat database MySQL: '.$e->getMessage());
            $this->line('  Pastikan MySQL (Laragon) sudah berjalan dan kredensial di .env.katalon benar.');

            return false;
        }

        return true;
    }
}
