<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data awal database khusus Black Box Testing (Katalon Studio).
 *
 * Hanya boleh dijalankan pada database yang namanya mengandung "katalon",
 * sehingga database development (si-pengadaan_ukdw) tidak pernah tersentuh.
 *
 *   php artisan migrate:fresh --env=katalon --seeder=KatalonTestingSeeder --force
 */
class KatalonTestingSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** Akun yang dipakai script Katalon; kata sandinya selalu dikembalikan ke nilai awal. */
    public const ACCOUNTS = [
        'super@sip.ukdw.ac.id',
        'kepalabiro2@sip.ukdw.ac.id',
        'logistik@sip.ukdw.ac.id',
        'kasir@sip.ukdw.ac.id',
        'wr2@sip.ukdw.ac.id',
        'krt@sip.ukdw.ac.id',
        'pemohon.fti@demo.sip-ukdw.test',
        'pemohon.bisnis@demo.sip-ukdw.test',
        'pemohon.baa@demo.sip-ukdw.test',
        'pemohon.perpustakaan@demo.sip-ukdw.test',
        'pemohon.kemahasiswaan@demo.sip-ukdw.test',
    ];

    public function run(): void
    {
        $this->ensureTestingDatabase();

        // 1. Katalog unit kerja + seluruh akun role (Super Admin, Kepala Biro 2,
        //    Logistik, Kasir, WR2, KRT, dan 5 akun Unit Pemohon).
        $this->call([
            RoleUnitSeeder::class,
            AuthenticationDemoSeeder::class,
        ]);

        // 2. Kata sandi akun uji selalu "password" dan tidak dalam status wajib ganti,
        //    sehingga test dapat diulang walau run sebelumnya mengubah kata sandi.
        $this->resetTestAccounts();

        // 3. Data transaksi realistis (20 permohonan melewati service aplikasi:
        //    approval, PO, invoice, pembayaran, distribusi, laporan kerusakan, anggaran).
        //    Memberi isi pada dashboard, laporan, riwayat, dan pagination.
        $this->call(ProcurementFlowSeeder::class);

        $this->command?->info('Database testing Katalon siap: '.DB::connection()->getDatabaseName());
    }

    private function ensureTestingDatabase(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        if (app()->environment('production') || ! str_contains(strtolower($database), 'katalon')) {
            throw new RuntimeException(
                "KatalonTestingSeeder hanya untuk database testing (nama mengandung 'katalon'). "
                ."Database aktif: '{$database}'. Jalankan dengan opsi --env=katalon."
            );
        }
    }

    private function resetTestAccounts(): void
    {
        User::query()
            ->whereIn('email', self::ACCOUNTS)
            ->get()
            ->each(function (User $user): void {
                $user->forceFill([
                    'password' => self::PASSWORD,
                    'password_reset_required' => false,
                    'password_reset_at' => null,
                    'temporary_password_expires_at' => null,
                    'temporary_password_used_at' => null,
                    'password_reset_token' => null,
                ])->save();
            });
    }
}
