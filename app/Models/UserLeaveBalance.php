<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLeaveBalance extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type_id',
        'allocated_days',
        'used_days',
        'remaining_days',
        'year',
    ];

    protected function casts(): array
    {
        return [
            'allocated_days' => 'integer',
            'used_days' => 'integer',
            'remaining_days' => 'integer',
            'year' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function recalculateRemaining(): void
    {
        $this->remaining_days = $this->allocated_days - $this->used_days;
        $this->save();
    }

    public function useDays(int $days): bool
    {
        if ($this->remaining_days < $days) {
            return false;
        }

        $this->used_days += $days;
        $this->recalculateRemaining();

        return true;
    }

    public function refundDays(int $days): void
    {
        $this->used_days -= $days;
        $this->recalculateRemaining();
    }
}
