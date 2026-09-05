<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Admin']);

        User::query()->updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'role_id' => $role->role_id,
                'user_name' => 'Test User',
                'password' => 'password',
            ]
        );

        if (! app()->environment('production')) {
            $this->call(UnitPemohonDemoSeeder::class);
        }
    }
}
