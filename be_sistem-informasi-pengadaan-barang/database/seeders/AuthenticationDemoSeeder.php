<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class AuthenticationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminRoleSeeder::class,
            KepalaBiro2RoleSeeder::class,
            UnitLogistikRoleSeeder::class,
            UnitKasirRoleSeeder::class,
            WakilRektor2RoleSeeder::class,
            UnitKrtRoleSeeder::class,
            UnitPemohonAccountSeeder::class,
        ]);
    }
}
