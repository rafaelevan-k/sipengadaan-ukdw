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
            ['email' => 'kepalabiro2@sip.ukdw.ac.id'],
            [
                'role_id' => $role->role_id,
                'unit_pemohon' => null,
                'password' => 'password',
            ]
        );
    }
}
