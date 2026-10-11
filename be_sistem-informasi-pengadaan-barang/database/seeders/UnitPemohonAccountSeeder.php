<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UnitPemohonAccountSeeder extends Seeder
{
    /** Existing demo identities, extracted from the former procurement seeders. */
    public const ACCOUNTS = [
        'fti' => ['pemohon.fti@demo.sip-ukdw.test', 'FTI'],
        'bisnis' => ['pemohon.bisnis@demo.sip-ukdw.test', 'Fakultas Bisnis'],
        'baa' => ['pemohon.baa@demo.sip-ukdw.test', 'BAA'],
        'perpustakaan' => ['pemohon.perpustakaan@demo.sip-ukdw.test', 'Perpustakaan'],
        'kemahasiswaan' => ['pemohon.kemahasiswaan@demo.sip-ukdw.test', 'Bagian Kemahasiswaan'],
    ];

    public function run(): void
    {
        $this->call(RoleUnitSeeder::class);
        $requesterRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);

        foreach (self::ACCOUNTS as [$email, $unit]) {
            User::query()->firstOrCreate(['email' => $email], [
                'role_id' => $requesterRole->role_id,
                'unit_pemohon' => $unit,
                'password' => 'password',
            ]);
        }

        // Preserve this legacy KRT identity, without using it as a requester.
        $krtRole = Role::query()->firstOrCreate(['role_name' => 'Unit KRT']);
        User::query()->firstOrCreate(['email' => 'pemohon.krt@demo.sip-ukdw.test'], [
            'role_id' => $krtRole->role_id,
            'unit_pemohon' => 'Kerumahtanggaan',
            'password' => 'password',
        ]);
    }
}
