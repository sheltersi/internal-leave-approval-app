<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            LeaveTypeSeeder::class,
        ]);

        // Create admin/manager user
        $admin = User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'role' => 'admin',
        ]);

        // Create regular employee
        User::factory()->create([
            'name' => 'Test Employee',
            'email' => 'test@example.com',
            'role' => 'employee',
        ]);

        // Create another employee
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'sher@gmail.com',
            'role' => 'employee',
        ]);
    }
}
