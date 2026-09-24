<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UnitLogistikRoleSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Logistik & Inventaris']);

        User::query()->updateOrCreate(
            ['email' => 'logistik@sip.ukdw.ac.id'],
            [
                'role_id' => $role->role_id,
                'unit_pemohon' => null,
                'password' => 'password',
            ]
        );
    }
}
