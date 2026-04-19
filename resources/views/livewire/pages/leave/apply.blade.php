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
                'allocated_days' => $balance->allocated_days,
                'used_days' => $balance->used_days,
                'remaining_days' => $balance->remaining_days,
                'leave_type' => [
                    'name' => $balance->leaveType->name,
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
            $this->addError('leave_type_id', 'Insufficient leave balance for this leave type.');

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

        session()->flash('message', 'Leave request submitted successfully!');

        $this->reset(['leave_type_id', 'start_date', 'end_date', 'reason', 'days_requested']);
        $this->loadBalances();
    }
}; ?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6">{{ __('Apply for Leave') }}</h2>

        @if (session()->has('message'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                {{ session('message') }}
            </div>
        @endif

        <!-- Leave Balances Summary -->
        <div class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($balances as $balance)
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-500">{{ $balance['leave_type']['name'] }}</div>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-2xl font-bold text-gray-800">{{ $balance['remaining_days'] }}</span>
                        <span class="text-sm text-gray-500">days remaining</span>
                    </div>
                    <div class="mt-1 text-xs text-gray-400">
                        {{ $balance['used_days'] }} used / {{ $balance['allocated_days'] }} allocated
                    </div>
                </div>
            @empty
                <div class="col-span-full text-gray-500 text-center py-4">
                    No leave balances found.
                </div>
            @endforelse
        </div>

        <!-- Application Form -->
        <div class="bg-white rounded-lg shadow p-6">
            <form wire:submit="submit" class="space-y-6">
                <!-- Leave Type -->
                <div>
                    <label for="leave_type_id" class="block text-sm font-medium text-gray-700">Leave Type</label>
                    <select wire:model="leave_type_id" id="leave_type_id"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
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
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('start_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_date" class="block text-sm font-medium text-gray-700">End Date</label>
                        <input type="date" wire:model="end_date" id="end_date"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @error('end_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Days Calculation -->
                @if ($days_requested)
                    <div class="p-4 bg-indigo-50 rounded-lg">
                        <span class="text-indigo-800 font-medium">{{ $days_requested }} day(s) requested</span>
                    </div>
                @endif

                <!-- Reason -->
                <div>
                    <label for="reason" class="block text-sm font-medium text-gray-700">Reason</label>
                    <textarea wire:model="reason" id="reason" rows="4"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Please provide a reason for your leave request..."></textarea>
                    @error('reason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
