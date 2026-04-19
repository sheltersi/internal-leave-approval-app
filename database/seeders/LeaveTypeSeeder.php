<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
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

        foreach ($leaveTypes as $leaveType) {
            LeaveType::create($leaveType);
        }
    }
}
