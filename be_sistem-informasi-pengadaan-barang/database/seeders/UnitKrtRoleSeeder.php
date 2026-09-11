<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UnitKrtRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit KRT']);

        User::query()->updateOrCreate(
            ['email' => 'krt@demo.sip-ukdw.test'],
            [
                'role_id' => $role->role_id,
                'user_name' => 'Unit KRT Demo',
                'nik' => '9000000005',
                'unit_pemohon' => null,
                'password' => 'password',
            ]
        );
    }
}
