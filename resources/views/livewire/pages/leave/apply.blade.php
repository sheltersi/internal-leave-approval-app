<?php

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\UserLeaveBalance;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public int $leave_type_id = 0;

    public string $start_date = '';

    public string $end_date = '';

    public string $reason = '';

    public ?int $days_requested = null;

    public array $leaveTypes = [];

    public array $balances = [];

    public function mount(): void
    {
        $this->leaveTypes = LeaveType::where('is_active', true)->get()->toArray();
        $this->initializeBalances();
        $this->loadBalances();
    }

    public function initializeBalances(): void
    {
        $user = Auth::user();
        if ($user) {
            LeaveBalanceService::initializeBalancesForUser($user);
        }
    }

    public function loadBalances(): void
    {
        $user = Auth::user();
        $currentYear = now()->year;

        $this->balances = UserLeaveBalance::with('leaveType')
            ->where('user_id', $user->id)
            ->where('year', $currentYear)
            ->get()
            ->map(fn ($balance) => [
                'id' => $balance->id,
                'leave_type_id' => $balance->leave_type_id,
                'allocated_days' => $balance->allocated_days,
                'used_days' => $balance->used_days,
                'remaining_days' => $balance->remaining_days,
                'leave_type' => [
                    'name' => $balance->leaveType->name,
                    'code' => $balance->leaveType->code,
                ],
            ])
            ->toArray();
    }

    public function updatedLeaveTypeId(): void
    {
        $this->calculateDays();
    }

    public function updatedStartDate(): void
    {
        $this->calculateDays();
    }

    public function updatedEndDate(): void
    {
        $this->calculateDays();
    }

    public function calculateDays(): void
    {
        if ($this->start_date && $this->end_date) {
            $start = Carbon::parse($this->start_date);
            $end = Carbon::parse($this->end_date);

            if ($end->lt($start)) {
                $this->days_requested = 0;
            } else {
                $this->days_requested = $start->diffInDays($end) + 1;
            }
        }
    }

    public function submit(): void
    {
        $this->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:10'],
        ]);

        $user = Auth::user();

        $balance = UserLeaveBalance::where('user_id', $user->id)
            ->where('leave_type_id', $this->leave_type_id)
            ->where('year', now()->year)
            ->first();

        if ($balance && $balance->remaining_days < $this->days_requested) {
            $this->js('if(window.showAlert){window.showAlert("error","Insufficient Balance","You do not have enough leave balance for this request.")}else{alert("Insufficient leave balance")}');

            return;
        }

        LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type_id' => $this->leave_type_id,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'days_requested' => $this->days_requested,
            'reason' => $this->reason,
            'status' => 'pending',
        ]);

        if ($balance) {
            $balance->useDays($this->days_requested);
        }

        $this->js('if(window.showAlert){window.showAlert("success","Request Submitted!","Your leave request has been submitted for approval.");setTimeout(()=>window.location.href="/dashboard",1500)}else{alert("Leave request submitted!");setTimeout(()=>window.location.href="/dashboard",1500)}');

        $this->reset(['leave_type_id', 'start_date', 'end_date', 'reason', 'days_requested']);
        $this->loadBalances();
    }
}; ?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">{{ __('Apply for Leave') }}</h2>

        <!-- Balance Stats Grid - Small Boxes on Top -->
        <div class="mb-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @forelse ($balances as $balance)
                <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100">
                    <div class="text-xs font-medium text-gray-500 uppercase tracking-wide truncate">
                        {{ $balance['leave_type']['name'] }}
                    </div>
                    <div class="mt-2 flex items-baseline gap-1">
                        <span class="text-2xl font-bold text-emerald-600">{{ $balance['remaining_days'] }}</span>
                        <span class="text-xs text-gray-400">/ {{ $balance['allocated_days'] }}</span>
                    </div>
                    <div class="mt-2">
                        <div class="w-full bg-gray-100 rounded-full h-1.5">
                            @php
                                $percentage = $balance['allocated_days'] > 0
                                    ? ($balance['used_days'] / $balance['allocated_days']) * 100
                                    : 0;
                            @endphp
                            <div class="h-1.5 rounded-full transition-all duration-300
                                @if($percentage >= 90) bg-red-500
                                @elseif($percentage >= 75) bg-amber-500
                                @else bg-emerald-500
                                @endif"
                                style="width: {{ min($percentage, 100) }}%"></div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-gray-500 text-center py-4 bg-white rounded-xl shadow-sm">
                    No leave balances found.
                </div>
            @endforelse
        </div>

        <!-- Application Form -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <form wire:submit="submit" x-data @submit.window="if ($event.detail?.component === $data.$instance_id) { $data.submit() }" class="space-y-6" x-ref="leaveForm">
                <!-- Leave Type -->
                <div>
                    <label for="leave_type_id" class="block text-sm font-medium text-gray-700">Leave Type</label>
                    <select wire:model="leave_type_id" id="leave_type_id"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="0">Select leave type</option>
                        @foreach ($leaveTypes as $type)
                            <option value="{{ $type['id'] }}">{{ $type['name'] }}</option>
                        @endforeach
                    </select>
                    @error('leave_type_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Date Range -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date</label>
                        <input type="date" wire:model="start_date" id="start_date"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('start_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                        <input type="date" wire:model="end_date" id="end_date"
                            class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @error('end_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Days Calculation -->
                @if ($days_requested)
                    <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-100">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="text-emerald-800 font-medium">{{ $days_requested }} day(s) requested</span>
                        </div>
                    </div>
                @endif

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700">Reason</label>
                    <textarea wire:model="reason" id="reason" rows="4"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                        placeholder="Please provide a reason for your leave request..."></textarea>
                    @error('reason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end">
                    <button type="submit"
                        class="inline-flex items-center px-6 py-3 bg-emerald-600 border border-transparent rounded-xl font-semibold text-sm text-white uppercase tracking-widest hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-lg shadow-emerald-200">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
