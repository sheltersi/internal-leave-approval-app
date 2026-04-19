<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Dashboard') }}
            </h2>
            <span class="text-sm text-gray-500">{{ now()->format('l, F j, Y') }}</span>
        </div>
    </x-slot>

    <div class="py-6">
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
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <!-- Total Remaining Days -->
                @php
                    $totalRemaining = \App\Models\UserLeaveBalance::where('user_id', auth()->id())
                        ->where('year', now()->year)
                        ->sum('remaining_days');
                    $pendingCount = \App\Models\LeaveRequest::where('user_id', auth()->id())
                        ->where('status', 'pending')
                        ->count();
                    $approvedCount = \App\Models\LeaveRequest::where('user_id', auth()->id())
                        ->where('status', 'approved')
                        ->whereYear('start_date', now()->year)
                        ->count();
                @endphp

                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Remaining Days</p>
                            <p class="text-3xl font-bold text-indigo-600">{{ $totalRemaining }}</p>
                        </div>
                        <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">This year</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Pending</p>
                            <p class="text-3xl font-bold text-amber-600">{{ $pendingCount }}</p>
                        </div>
                        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">Awaiting approval</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Approved</p>
                            <p class="text-3xl font-bold text-emerald-600">{{ $approvedCount }}</p>
                        </div>
                        <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">This year</p>
                </div>

                @if (auth()->user()->isManager())
                    @php
                        $pendingApprovals = \App\Models\LeaveRequest::where('status', 'pending')->count();
                    @endphp
                    <a href="{{ route('leave.approvals') }}" wire:navigate class="block bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl shadow-sm p-6 text-white hover:shadow-lg transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-indigo-100">To Approve</p>
                                <p class="text-3xl font-bold">{{ $pendingApprovals }}</p>
                            </div>
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-indigo-200 mt-2">Tap to review</p>
                    </a>
                @else
                    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Next Leave</p>
                                @php
                                    $nextLeave = \App\Models\LeaveRequest::where('user_id', auth()->id())
                                        ->where('status', 'approved')
                                        ->where('start_date', '>=', now())
                                        ->orderBy('start_date')
                                        ->first();
                                @endphp
                                <p class="text-xl font-bold text-gray-800">
                                    {{ $nextLeave ? $nextLeave->start_date->format('M d') : 'None' }}
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 15.546c-.523-.89-1.277-1.67-2.203-2.271M15 11.38A5.973 5.973 0 0112 12a5.973 5.973 0 01-3-3.38m9 8.38V8.548a2.355 2.355 0 00-1.045-1.96 2.353 2.353 0 00-2.406-.09 2.355 2.355 0 00-1.845 2.302V14m0 0v2.25a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 14.25V8.548a2.355 2.355 0 00-1.045-1.96 2.353 2.353 0 00-2.406-.09 2.355 2.355 0 00-1.845 2.302V14"/>
                                </svg>
                            </div>
                        </div>
                        <p class="text-xs text-gray-400 mt-2">
                            {{ $nextLeave ? $nextLeave->leaveType->name : 'No upcoming leave' }}
                        </p>
                    </div>
                @endif
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('leave.apply') }}" wire:navigate
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Apply for Leave
                    </a>
                    <a href="{{ route('leave.my-requests') }}" wire:navigate
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <svg class="w-5 h-5 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        My Requests
                    </a>
                    <a href="{{ route('leave.balances') }}" wire:navigate
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <svg class="w-5 h-5 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        View Balances
                    </a>
                    @if (auth()->user()->isManager())
                        <a href="{{ route('leave.approvals') }}" wire:navigate
                            class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Pending Approvals
                            @if ($pendingApprovals > 0)
                                <span class="ml-2 bg-white text-amber-600 text-xs font-bold px-2 py-0.5 rounded-full">{{ $pendingApprovals }}</span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                    <a href="{{ route('leave.my-requests') }}" wire:navigate class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @php
                        $recentRequests = \App\Models\LeaveRequest::where('user_id', auth()->id())
                            ->with('leaveType')
                            ->orderBy('created_at', 'desc')
                            ->limit(5)
                            ->get();
                    @endphp

                    @forelse ($recentRequests as $request)
                        <div class="px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center
                                    @if($request->status === 'approved') bg-emerald-100 text-emerald-600
                                    @elseif($request->status === 'rejected') bg-red-100 text-red-600
                                    @else bg-amber-100 text-amber-600
                                    @endif">
                                    @if($request->status === 'approved')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    @elseif($request->status === 'rejected')
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $request->leaveType->name }}</p>
                                    <p class="text-sm text-gray-500">{{ $request->start_date->format('M d') }} - {{ $request->end_date->format('M d') }} · {{ $request->days_requested }} days</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    @if($request->status === 'approved') bg-emerald-100 text-emerald-800
                                    @elseif($request->status === 'rejected') bg-red-100 text-red-800
                                    @else bg-amber-100 text-amber-800
                                    @endif">
                                    {{ ucfirst($request->status) }}
                                </span>
                                <p class="text-xs text-gray-400 mt-1">{{ $request->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No requests yet</h3>
                            <p class="mt-1 text-sm text-gray-500">Get started by creating a new leave request.</p>
                            <div class="mt-6">
                                <a href="{{ route('leave.apply') }}" wire:navigate
                                    class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Apply for Leave
                                </a>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Leave Type Summary -->
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Leave Balance Summary</h3>
                    <div class="space-y-4">
                        @php
                            $balances = \App\Models\UserLeaveBalance::where('user_id', auth()->id())
                                ->where('year', now()->year)
                                ->with('leaveType')
                                ->limit(4)
                                ->get();
                        @endphp

                        @forelse ($balances as $balance)
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium text-gray-700">{{ $balance->leaveType->name }}</span>
                                    <span class="text-gray-500">{{ $balance->remaining_days }} / {{ $balance->allocated_days }} days</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    @php
                                        $percentage = $balance->allocated_days > 0 ? ($balance->used_days / $balance->allocated_days) * 100 : 0;
                                        $color = $percentage >= 90 ? 'bg-red-500' : ($percentage >= 75 ? 'bg-amber-500' : 'bg-emerald-500');
                                    @endphp
                                    <div class="{{ $color }} h-2 rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 text-center py-4">No leave balances available.</p>
                        @endforelse

                        @if ($balances->count() > 0)
                            <a href="{{ route('leave.balances') }}" wire:navigate class="block text-center text-sm text-indigo-600 hover:text-indigo-800 font-medium mt-4">
                                View all balances →
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Tips Card -->
                <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl shadow-sm p-6 text-white">
                    <h3 class="text-lg font-semibold mb-2">Quick Tip</h3>
                    <p class="text-indigo-100 text-sm mb-4">
                        Plan your leave early to ensure smooth team coverage. Submit requests at least 2 weeks in advance for annual leave.
                    </p>
                    <div class="bg-white/10 rounded-lg p-3">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-indigo-200 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <p class="text-xs text-indigo-100">
                                Sick leave can be applied for retroactively within 24 hours of your absence.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
