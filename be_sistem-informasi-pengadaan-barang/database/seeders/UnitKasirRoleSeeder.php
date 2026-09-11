<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UnitKasirRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Kasir']);

        User::query()->updateOrCreate(
            ['email' => 'kasir@demo.sip-ukdw.test'],
            [
                'role_id' => $role->role_id,
                'user_name' => 'Unit Kasir Demo',
                'nik' => '9000000004',
                'unit_pemohon' => null,
                'password' => 'password',
            ]
        );
    }
}
