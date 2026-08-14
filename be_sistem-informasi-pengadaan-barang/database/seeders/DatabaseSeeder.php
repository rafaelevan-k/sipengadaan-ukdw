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
        // User::factory(10)->create();

        $role = Role::query()->create([
            'role_name' => 'Admin',
        ]);

        User::factory()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
