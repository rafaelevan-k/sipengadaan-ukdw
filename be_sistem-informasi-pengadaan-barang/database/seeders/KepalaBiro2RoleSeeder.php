<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class KepalaBiro2RoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Kepala Biro 2']);

        User::query()->updateOrCreate(
            ['email' => 'kepala.biro2@demo.sip-ukdw.test'],
            [
                'role_id' => $role->role_id,
                'user_name' => 'Kepala Biro 2 Demo',
                'nik' => '9000000001',
                'unit_pemohon' => null,
                'password' => 'password',
            ]
        );
    }
}
