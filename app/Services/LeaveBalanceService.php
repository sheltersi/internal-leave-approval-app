<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Models\UserLeaveBalance;

class LeaveBalanceService
{
    public static function initializeBalancesForUser(User $user, ?int $year = null): void
    {
        $year = $year ?? now()->year;

        $leaveTypes = LeaveType::where('is_active', true)->get();

        foreach ($leaveTypes as $leaveType) {
            UserLeaveBalance::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'leave_type_id' => $leaveType->id,
                    'year' => $year,
                ],
                [
                    'allocated_days' => $leaveType->default_days,
                    'used_days' => 0,
                    'remaining_days' => $leaveType->default_days,
                ]
            );
        }
    }

    public static function getOrCreateBalance(User $user, int $leaveTypeId, ?int $year = null): UserLeaveBalance
    {
        $year = $year ?? now()->year;

        return UserLeaveBalance::firstOrCreate(
            [
                'user_id' => $user->id,
                'leave_type_id' => $leaveTypeId,
                'year' => $year,
            ],
            [
                'allocated_days' => LeaveType::find($leaveTypeId)->default_days ?? 0,
                'used_days' => 0,
                'remaining_days' => LeaveType::find($leaveTypeId)->default_days ?? 0,
            ]
        );
    }

    public static function refundLeaveDays(LeaveRequest $leaveRequest): void
    {
        $balance = UserLeaveBalance::where('user_id', $leaveRequest->user_id)
            ->where('leave_type_id', $leaveRequest->leave_type_id)
            ->where('year', $leaveRequest->created_at->year)
            ->first();

        if ($balance) {
            $balance->refundDays($leaveRequest->days_requested);
        }
    }
}
