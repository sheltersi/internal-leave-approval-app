<?php

namespace App\Providers;

use App\Models\LeaveType;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        URL::forceHttps();

        // Seed data for mobile app (runs on first launch)
        $this->seedMobileData();
    }

    /**
     * Seed essential data for the mobile app.
     * This ensures seed data exists in the SQLite database on the device.
     */
    private function seedMobileData(): void
    {
        try {
            // Run migrations first if tables don't exist or on fresh install
            if (! Schema::hasTable('leave_types')) {
                \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true, '--seed' => false]);
            }
        } catch (\Exception $e) {
            // Ignore migration errors - may already be migrated
        }

        // Seed Leave Types if empty
        if (LeaveType::count() === 0) {
            $leaveTypes = [
                [
                    'name' => 'Annual Leave',
                    'code' => 'annual',
                    'description' => 'Paid annual vacation leave',
                    'default_days' => 21,
                    'is_paid' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'Sick Leave',
                    'code' => 'sick',
                    'description' => 'Medical or sick leave',
                    'default_days' => 10,
                    'is_paid' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'Personal Leave',
                    'code' => 'personal',
                    'description' => 'Personal time off',
                    'default_days' => 5,
                    'is_paid' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'Unpaid Leave',
                    'code' => 'unpaid',
                    'description' => 'Leave without pay',
                    'default_days' => 30,
                    'is_paid' => false,
                    'is_active' => true,
                ],
                [
                    'name' => 'Maternity Leave',
                    'code' => 'maternity',
                    'description' => 'Maternity leave for new mothers',
                    'default_days' => 90,
                    'is_paid' => true,
                    'is_active' => true,
                ],
                [
                    'name' => 'Paternity Leave',
                    'code' => 'paternity',
                    'description' => 'Paternity leave for new fathers',
                    'default_days' => 14,
                    'is_paid' => true,
                    'is_active' => true,
                ],
            ];

            foreach ($leaveTypes as $type) {
                LeaveType::create($type);
            }
        }

        // Create default users if users table is empty
        if (User::count() === 0) {
            // Create admin/manager
            $admin = User::create([
                'name' => 'Manager User',
                'email' => 'manager@example.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]);

            // Create employee
            $employee = User::create([
                'name' => 'Test Employee',
                'email' => 'test@example.com',
                'password' => Hash::make('password'),
                'role' => 'employee',
            ]);

            // Create another employee
            User::create([
                'name' => 'Test User',
                'email' => 'sher@gmail.com',
                'password' => Hash::make('password'),
                'role' => 'employee',
            ]);

            // Initialize leave balances for seeded users
            if (class_exists(LeaveBalanceService::class)) {
                LeaveBalanceService::initializeBalancesForUser($admin);
                LeaveBalanceService::initializeBalancesForUser($employee);
            }
        }
    }
}
