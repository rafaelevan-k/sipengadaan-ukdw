<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SuperAdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $role = Role::query()->firstOrCreate([
                'role_name' => Role::displayNameFor(Role::SUPER_ADMIN),
            ], [
                'kode_unit' => null,
                'aktif' => true,
            ]);

            // Initial credentials only: repeat seeding must preserve later password changes.
            // The User model hashes the password before it is stored.
            User::query()->firstOrCreate([
                'email' => 'super@sip.ukdw.ac.id',
            ], [
                'role_id' => $role->role_id,
                'unit_pemohon' => null,
                'password' => 'password',
            ]);
        });
    }
}
