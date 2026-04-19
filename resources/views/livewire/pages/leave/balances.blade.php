<?php

use App\Models\UserLeaveBalance;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public array $balances = [];

    public int $year;

    public function mount(): void
    {
        $this->year = now()->year;
        $this->loadBalances();
    }

    public function updatedYear(): void
    {
        $this->loadBalances();
    }

    public function loadBalances(): void
    {
        $this->balances = UserLeaveBalance::with('leaveType')
            ->where('user_id', Auth::id())
            ->where('year', $this->year)
            ->get()
            ->map(fn ($balance) => [
                'id' => $balance->id,
                'leave_type' => [
                    'name' => $balance->leaveType->name,
                    'code' => $balance->leaveType->code,
                    'description' => $balance->leaveType->description,
                ],
                'allocated_days' => $balance->allocated_days,
                'used_days' => $balance->used_days,
                'remaining_days' => $balance->remaining_days,
            ])
            ->toArray();
    }

    public function getUsagePercentage(array $balance): int
    {
        if ($balance['allocated_days'] === 0) {
            return 0;
        }

        return (int) round(($balance['used_days'] / $balance['allocated_days']) * 100);
    }

    public function getProgressColor(int $percentage): string
    {
        if ($percentage >= 90) {
            return 'bg-red-500';
        } elseif ($percentage >= 75) {
            return 'bg-yellow-500';
        }

        return 'bg-green-500';
    }
}; ?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-semibold text-gray-800">{{ __('Leave Balances') }}</h2>
            <div class="flex items-center gap-2">
                <label for="year" class="text-sm text-gray-600">Year:</label>
                <select wire:model="year" id="year"
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="{{ now()->year - 1 }}">{{ now()->year - 1 }}</option>
                    <option value="{{ now()->year }}">{{ now()->year }}</option>
                    <option value="{{ now()->year + 1 }}">{{ now()->year + 1 }}</option>
                </select>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
            @forelse ($balances as $balance)
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">{{ $balance['leave_type']['name'] }}</h3>
                            <p class="text-sm text-gray-500 mt-1">{{ $balance['leave_type']['description'] ?? 'No description' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-3xl font-bold text-indigo-600">{{ $balance['remaining_days'] }}</span>
                            <span class="text-sm text-gray-500 block">days remaining</span>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-4">
                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                            <span>{{ $balance['used_days'] }} used</span>
                            <span>{{ $balance['allocated_days'] }} total</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            @php
                                $percentage = $this->getUsagePercentage($balance);
                                $color = $this->getProgressColor($percentage);
                            @endphp
                            <div class="{{ $color }} h-2.5 rounded-full transition-all duration-300"
                                style="width: {{ $percentage }}%"></div>
                        </div>
                    </div>

                    <!-- Stats Grid -->
                    <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="bg-gray-50 rounded p-2">
                            <div class="text-lg font-semibold text-gray-800">{{ $balance['allocated_days'] }}</div>
                            <div class="text-xs text-gray-500">Allocated</div>
                        </div>
                        <div class="bg-gray-50 rounded p-2">
                            <div class="text-lg font-semibold text-gray-800">{{ $balance['used_days'] }}</div>
                            <div class="text-xs text-gray-500">Used</div>
                        </div>
                        <div class="bg-indigo-50 rounded p-2">
                            <div class="text-lg font-semibold text-indigo-600">{{ $balance['remaining_days'] }}</div>
                            <div class="text-xs text-indigo-500">Remaining</div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-12 bg-white rounded-lg shadow">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No leave balances</h3>
                    <p class="mt-1 text-sm text-gray-500">Your leave balances will appear here once they are allocated.</p>
                </div>
            @endforelse
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('leave.apply') }}" wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Apply for Leave
                </a>
                <a href="{{ route('leave.my-requests') }}" wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                    View My Requests
                </a>
            </div>
        </div>
    </div>
</div>
