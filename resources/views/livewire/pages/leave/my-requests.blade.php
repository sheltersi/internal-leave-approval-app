<?php

use App\Models\LeaveRequest;
use App\Models\UserLeaveBalance;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public array $requests = [];

    public string $filter = 'all';

    public function mount(): void
    {
        $this->loadRequests();
    }

    public function updatedFilter(): void
    {
        $this->loadRequests();
    }

    public function loadRequests(): void
    {
        $query = LeaveRequest::with('leaveType')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc');

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        $this->requests = $query->get()
            ->map(fn ($request) => [
                'id' => $request->id,
                'leave_type' => [
                    'name' => $request->leaveType->name,
                ],
                'start_date' => $request->start_date->format('M d, Y'),
                'end_date' => $request->end_date->format('M d, Y'),
                'days_requested' => $request->days_requested,
                'status' => $request->status,
                'reason' => $request->reason,
                'created_at' => $request->created_at->format('M d, Y'),
                'approved_at' => $request->approved_at?->format('M d, Y'),
                'rejection_reason' => $request->rejection_reason,
            ])
            ->toArray();
    }

    public function cancelRequest(int $requestId): void
    {
        $request = LeaveRequest::findOrFail($requestId);

        if ($request->user_id !== Auth::id() || ! $request->isPending()) {
            return;
        }

        // Refund the days
        $balance = UserLeaveBalance::where('user_id', Auth::id())
            ->where('leave_type_id', $request->leave_type_id)
            ->where('year', $request->created_at->year)
            ->first();

        if ($balance) {
            $balance->refundDays($request->days_requested);
        }

        $request->delete();

        $this->js('if(window.AndroidBridge){window.AndroidBridge.showSuccess("Leave request cancelled successfully.")}else{alert("Leave request cancelled successfully.")}');
        $this->loadRequests();
    }

    public function getStatusColor(string $status): string
    {
        return match ($status) {
            'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'rejected' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-amber-100 text-amber-800 border-amber-200',
        };
    }

    public function getStatusIcon(string $status): string
    {
        return match ($status) {
            'approved' => '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
            'rejected' => '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
            default => '<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        };
    }
}; ?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <h2 class="text-2xl font-bold text-gray-800">{{ __('My Leave Requests') }}</h2>
            <a href="{{ route('leave.apply') }}" wire:navigate
                class="inline-flex items-center justify-center px-4 py-2 bg-emerald-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 focus:bg-emerald-700 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-lg shadow-emerald-200">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Apply for Leave
            </a>
        </div>

        <!-- Stats Summary -->
        @php
            $pendingCount = collect($requests)->where('status', 'pending')->count();
            $approvedCount = collect($requests)->where('status', 'approved')->count();
            $rejectedCount = collect($requests)->where('status', 'rejected')->count();
        @endphp
        <div class="grid grid-cols-3 gap-3 mb-6">
            <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100">
                <div class="text-xs font-medium text-gray-500 uppercase">Pending</div>
                <div class="text-2xl font-bold text-amber-600">{{ $pendingCount }}</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100">
                <div class="text-xs font-medium text-gray-500 uppercase">Approved</div>
                <div class="text-2xl font-bold text-emerald-600">{{ $approvedCount }}</div>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-4 border border-gray-100">
                <div class="text-xs font-medium text-gray-500 uppercase">Rejected</div>
                <div class="text-2xl font-bold text-rose-600">{{ $rejectedCount }}</div>
            </div>
        </div>

        <!-- Filter -->
        <div class="mb-4">
            <label for="filter" class="block text-sm font-medium text-gray-700 mb-2">Filter by Status</label>
            <select wire:model="filter" id="filter"
                class="block w-full sm:w-auto rounded-xl border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                <option value="all">All Requests</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>

        <!-- Requests List -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            @if (count($requests) > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($requests as $request)
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ $request['leave_type']['name'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $request['start_date'] }} - {{ $request['end_date'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ $request['days_requested'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-full border {{ $this->getStatusColor($request['status']) }}">
                                            {!! $this->getStatusIcon($request['status']) !!}
                                            {{ ucfirst($request['status']) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $request['created_at'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        @if ($request['status'] === 'pending')
                                            <button wire:click="cancelRequest({{ $request['id'] }})"
                                                wire:confirm="Are you sure you want to cancel this request?"
                                                class="inline-flex items-center px-3 py-1.5 bg-rose-100 text-rose-700 rounded-lg text-xs font-medium hover:bg-rose-200 transition">
                                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                                Cancel
                                            </button>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-8 text-center">
                    <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <p class="text-lg font-medium text-gray-900">No leave requests found.</p>
                    <p class="mt-1 text-sm text-gray-500">Apply for your first leave!</p>
                    <a href="{{ route('leave.apply') }}" wire:navigate
                        class="mt-4 inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition">
                        Apply Now
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
