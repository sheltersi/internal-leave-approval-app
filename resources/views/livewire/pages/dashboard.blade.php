<?php

use App\Models\LeaveRequest;
use App\Models\UserLeaveBalance;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public int $totalRemaining = 0;

    public int $pendingCount = 0;

    public int $approvedCount = 0;

    public int $pendingApprovals = 0;

    public $nextLeave = null;

    public array $recentRequests = [];

    public array $balances = [];

    public function mount(): void
    {
        $this->loadStats();
    }

    public function loadStats(): void
    {
        $userId = Auth::id();

        // Total remaining days
        $this->totalRemaining = UserLeaveBalance::where('user_id', $userId)
            ->where('year', now()->year)
            ->sum('remaining_days');

        // Pending count
        $this->pendingCount = LeaveRequest::where('user_id', $userId)
            ->where('status', 'pending')
            ->count();

        // Approved count
        $this->approvedCount = LeaveRequest::where('user_id', $userId)
            ->where('status', 'approved')
            ->whereYear('start_date', now()->year)
            ->count();

        // Pending approvals for managers
        if (Auth::user()->isManager()) {
            $this->pendingApprovals = LeaveRequest::where('status', 'pending')->count();
        }

        // Next leave
        $this->nextLeave = LeaveRequest::where('user_id', $userId)
            ->where('status', 'approved')
            ->where('start_date', '>=', now())
            ->with('leaveType')
            ->orderBy('start_date')
            ->first();

        // Recent requests
        $this->recentRequests = LeaveRequest::where('user_id', $userId)
            ->with('leaveType')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'leave_type' => ['name' => $r->leaveType->name],
                'start_date' => $r->start_date->format('M d'),
                'end_date' => $r->end_date->format('M d'),
                'days_requested' => $r->days_requested,
                'status' => $r->status,
                'created_at' => $r->created_at->diffForHumans(),
            ])
            ->toArray();

        // Balances for progress bars
        $this->balances = UserLeaveBalance::where('user_id', $userId)
            ->where('year', now()->year)
            ->with('leaveType')
            ->limit(4)
            ->get()
            ->map(fn ($b) => [
                'name' => $b->leaveType->name,
                'remaining_days' => $b->remaining_days,
                'allocated_days' => $b->allocated_days,
                'used_days' => $b->used_days,
                'percentage' => $b->allocated_days > 0 ? ($b->used_days / $b->allocated_days) * 100 : 0,
            ])
            ->toArray();
    }

    public function getStatusColor(string $status): string
    {
        return match ($status) {
            'approved' => 'bg-emerald-100 text-emerald-800',
            'rejected' => 'bg-red-100 text-red-800',
            default => 'bg-amber-100 text-amber-800',
        };
    }

    public function getProgressColor(float $percentage): string
    {
        if ($percentage >= 90) {
            return 'bg-emerald-600';
        } elseif ($percentage >= 75) {
            return 'bg-emerald-500';
        }

        return 'bg-emerald-400';
    }
}; ?>

<div wire:poll.10s="loadStats" x-data="{ init() { window.Livewire?.on('refresh-dashboard', () => $wire.loadStats()) } }" x-init="init()" class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Welcome Section -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">
                Welcome back, {{ auth()->user()->name }}!
            </h1>
            <p class="text-gray-600 mt-1">
                @if (auth()->user()->isManager())
                    Manager Dashboard - Manage leave requests and team overview
                @else
                    Here's your leave overview and quick actions
                @endif
            </p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <!-- Remaining Days -->
            <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Remaining</p>
                        <p class="text-2xl font-bold text-emerald-600">{{ $totalRemaining }}</p>
                    </div>
                    <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Pending -->
            <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Pending</p>
                        <p class="text-2xl font-bold text-amber-600">{{ $pendingCount }}</p>
                    </div>
                    <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Approved -->
            <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Approved</p>
                        <p class="text-2xl font-bold text-emerald-600">{{ $approvedCount }}</p>
                    </div>
                    <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Conditional: Next Leave or Pending Approvals -->
            @if (auth()->user()->isManager())
                <a href="{{ route('leave.approvals') }}" wire:navigate
                    class="block bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl shadow-sm p-5 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-emerald-100 uppercase tracking-wide">To Approve</p>
                            <p class="text-2xl font-bold">{{ $pendingApprovals }}</p>
                        </div>
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                    </div>
                </a>
            @else
                <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Next Leave</p>
                            <p class="text-lg font-bold text-gray-800">
                                {{ $nextLeave ? $nextLeave->start_date->format('M d') : '—' }}
                            </p>
                        </div>
                        <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 15.546c-.523-.89-1.277-1.67-2.203-2.271"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $nextLeave ? $nextLeave->leaveType->name : 'No upcoming leave' }}
                    </p>
                </div>
            @endif
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-6">
            <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-3">Quick Actions</h3>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('leave.apply') }}" wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-lg font-medium text-sm text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Apply for Leave
                </a>
                <a href="{{ route('leave.my-requests') }}" wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-medium text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    My Requests
                </a>
                <a href="{{ route('leave.balances') }}" wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-medium text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                    <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    View Balances
                </a>
                @if (auth()->user()->isManager())
                    <a href="{{ route('leave.approvals') }}" wire:navigate
                        class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-lg font-medium text-sm text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Approvals
                        @if ($pendingApprovals > 0)
                            <span class="ml-2 bg-white text-amber-600 text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingApprovals }}</span>
                        @endif
                    </a>
                @endif
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Activity -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">Recent Activity</h3>
                    <a href="{{ route('leave.my-requests') }}" wire:navigate class="text-xs text-emerald-600 hover:text-emerald-800 font-medium">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($recentRequests as $request)
                        <div class="px-5 py-3 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center text-sm
                                    {{ $this->getStatusColor($request['status']) }}">
                                    @if($request['status'] === 'approved')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    @elseif($request['status'] === 'rejected')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $request['leave_type']['name'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $request['start_date'] }} - {{ $request['end_date'] }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $this->getStatusColor($request['status']) }}">
                                    {{ ucfirst($request['status']) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center">
                            <p class="text-sm text-gray-500">No requests yet</p>
                            <a href="{{ route('leave.apply') }}" wire:navigate class="mt-2 inline-flex items-center text-sm text-emerald-600 hover:text-emerald-800 font-medium">
                                Apply now →
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Balance Summary -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-4">Leave Balance Summary</h3>
                <div class="space-y-4">
                    @forelse ($balances as $balance)
                        <div>
                            <div class="flex justify-between text-sm mb-1.5">
                                <span class="font-medium text-gray-700">{{ $balance['name'] }}</span>
                                <span class="text-gray-500">{{ $balance['remaining_days'] }} / {{ $balance['allocated_days'] }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="{{ $this->getProgressColor($balance['percentage']) }} h-2 rounded-full transition-all duration-300"
                                    style="width: {{ min($balance['percentage'], 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 text-center py-4">No leave balances available.</p>
                    @endforelse
                </div>
                <a href="{{ route('leave.balances') }}" wire:navigate class="block text-center text-sm text-emerald-600 hover:text-emerald-800 font-medium mt-4">
                    View all balances →
                </a>
            </div>
        </div>

        <!-- Tip Card -->
        <div class="mt-6 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl shadow-sm p-5 text-white">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold mb-1">Quick Tip</h3>
                    <p class="text-sm text-emerald-100">
                        Plan your leave early to ensure smooth team coverage. Submit requests at least 2 weeks in advance for annual leave.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
