<?php

use App\Models\LeaveRequest;
use App\Models\UserLeaveBalance;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    public array $pendingRequests = [];

    public array $processedRequests = [];

    public string $activeTab = 'pending';

    public string $rejectionReason = '';

    public ?int $selectedRequestId = null;

    public string $filter = 'all';

    public function mount(): void
    {
        if (! Auth::user()->isManager()) {
            abort(403, 'Unauthorized access.');
        }

        $this->loadRequests();
    }

    public function updatedFilter(): void
    {
        $this->loadRequests();
    }

    public function loadRequests(): void
    {
        // Pending requests
        $this->pendingRequests = LeaveRequest::with(['user', 'leaveType'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($request) => [
                'id' => $request->id,
                'user' => [
                    'name' => $request->user->name,
                    'email' => $request->user->email,
                ],
                'leave_type' => [
                    'name' => $request->leaveType->name,
                ],
                'start_date' => $request->start_date->format('M d, Y'),
                'end_date' => $request->end_date->format('M d, Y'),
                'days_requested' => $request->days_requested,
                'reason' => $request->reason,
                'created_at' => $request->created_at->format('M d, Y'),
                'submitted_days_ago' => $request->created_at->diffInDays(now()),
            ])
            ->toArray();

        // Processed requests
        $query = LeaveRequest::with(['user', 'leaveType', 'approver'])
            ->whereIn('status', ['approved', 'rejected']);

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        $this->processedRequests = $query->orderBy('approved_at', 'desc')
            ->get()
            ->map(fn ($request) => [
                'id' => $request->id,
                'user' => [
                    'name' => $request->user->name,
                    'email' => $request->user->email,
                ],
                'leave_type' => [
                    'name' => $request->leaveType->name,
                ],
                'start_date' => $request->start_date->format('M d, Y'),
                'end_date' => $request->end_date->format('M d, Y'),
                'days_requested' => $request->days_requested,
                'status' => $request->status,
                'reason' => $request->reason,
                'rejection_reason' => $request->rejection_reason,
                'approved_by' => $request->approver?->name,
                'approved_at' => $request->approved_at?->format('M d, Y'),
            ])
            ->toArray();
    }

    public function approve(int $requestId): void
    {
        $request = LeaveRequest::findOrFail($requestId);

        if (! $request->isPending()) {
            return;
        }

        $request->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        session()->flash('message', 'Leave request approved successfully.');
        $this->loadRequests();
    }

    public function confirmReject(int $requestId): void
    {
        $this->selectedRequestId = $requestId;
        $this->rejectionReason = '';
    }

    public function reject(): void
    {
        $this->validate([
            'rejectionReason' => ['required', 'string', 'min:5'],
        ]);

        $request = LeaveRequest::findOrFail($this->selectedRequestId);

        if (! $request->isPending()) {
            return;
        }

        // Refund the days to user balance
        $balance = UserLeaveBalance::where('user_id', $request->user_id)
            ->where('leave_type_id', $request->leave_type_id)
            ->where('year', $request->created_at->year)
            ->first();

        if ($balance) {
            $balance->refundDays($request->days_requested);
        }

        $request->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'rejection_reason' => $this->rejectionReason,
        ]);

        $this->selectedRequestId = null;
        $this->rejectionReason = '';

        session()->flash('message', 'Leave request rejected.');
        $this->loadRequests();
    }

    public function cancelReject(): void
    {
        $this->selectedRequestId = null;
        $this->rejectionReason = '';
    }

    public function getStatusColor(string $status): string
    {
        return match ($status) {
            'approved' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            default => 'bg-yellow-100 text-yellow-800',
        };
    }
}; ?>

<div class="py-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-semibold text-gray-800 mb-6">{{ __('Leave Request Approvals') }}</h2>

        @if (session()->has('message'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                {{ session('message') }}
            </div>
        @endif

        <!-- Tabs -->
        <div class="border-b border-gray-200 mb-6">
            <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                <button wire:click="$set('activeTab', 'pending')"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm {{ $activeTab === 'pending' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    Pending ({{ count($pendingRequests) }})
                </button>
                <button wire:click="$set('activeTab', 'processed')"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm {{ $activeTab === 'processed' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                    Processed ({{ count($processedRequests) }})
                </button>
            </nav>
        </div>

        @if ($activeTab === 'pending')
            <!-- Pending Requests -->
            <div class="space-y-4">
                @forelse ($pendingRequests as $request)
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-lg font-semibold text-gray-800">{{ $request['user']['name'] }}</h3>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Pending
                                    </span>
                                    @if ($request['submitted_days_ago'] > 3)
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                            Overdue
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-500">{{ $request['user']['email'] }}</p>

                                <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                                    <div>
                                        <span class="text-xs text-gray-500 block">Leave Type</span>
                                        <span class="text-sm font-medium text-gray-800">{{ $request['leave_type']['name'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-gray-500 block">Dates</span>
                                        <span class="text-sm font-medium text-gray-800">{{ $request['start_date'] }} - {{ $request['end_date'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-gray-500 block">Days</span>
                                        <span class="text-sm font-medium text-gray-800">{{ $request['days_requested'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-xs text-gray-500 block">Submitted</span>
                                        <span class="text-sm font-medium text-gray-800">{{ $request['created_at'] }}</span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <span class="text-xs text-gray-500 block">Reason</span>
                                    <p class="text-sm text-gray-800">{{ $request['reason'] }}</p>
                                </div>
                            </div>

                            <div class="mt-4 sm:mt-0 sm:ml-6 flex sm:flex-col gap-2">
                                <button wire:click="approve({{ $request['id'] }})"
                                    class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Approve
                                </button>
                                <button wire:click="confirmReject({{ $request['id'] }})"
                                    class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:bg-red-700 active:bg-red-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    Reject
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 bg-white rounded-lg shadow">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No pending requests</h3>
                        <p class="mt-1 text-sm text-gray-500">All leave requests have been processed.</p>
                    </div>
                @endforelse
            </div>
        @else
            <!-- Processed Requests -->
            <div>
                <!-- Filter -->
                <div class="mb-4">
                    <label for="filter" class="block text-sm font-medium text-gray-700 mb-2">Filter by Status</label>
                    <select wire:model="filter" id="filter"
                        class="block w-full sm:w-auto rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="all">All</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>

                <div class="bg-white rounded-lg shadow overflow-hidden">
                    @if (count($processedRequests) > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Processed By</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($processedRequests as $request)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">{{ $request['user']['name'] }}</div>
                                                <div class="text-sm text-gray-500">{{ $request['user']['email'] }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $request['leave_type']['name'] }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $request['start_date'] }} - {{ $request['end_date'] }}<br>
                                                <span class="text-xs">({{ $request['days_requested'] }} days)</span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $this->getStatusColor($request['status']) }}">
                                                    {{ ucfirst($request['status']) }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $request['approved_by'] ?? 'N/A' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $request['approved_at'] ?? 'N/A' }}
                                            </td>
                                        </tr>
                                        @if ($request['rejection_reason'])
                                            <tr class="bg-gray-50">
                                                <td colspan="6" class="px-6 py-3 text-sm text-gray-600">
                                                    <span class="font-medium">Rejection reason:</span> {{ $request['rejection_reason'] }}
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-6 text-center text-gray-500">
                            No processed requests found.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Rejection Modal -->
        @if ($selectedRequestId)
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center p-4 z-50">
                <div class="bg-white rounded-lg shadow-xl max-w-lg w-full p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Reject Leave Request</h3>
                    <p class="text-sm text-gray-600 mb-4">Please provide a reason for rejecting this leave request.</p>

                    <textarea wire:model="rejectionReason" rows="3"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Enter rejection reason..."></textarea>
                    @error('rejectionReason')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-6 flex justify-end gap-3">
                        <button wire:click="cancelReject"
                            class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Cancel
                        </button>
                        <button wire:click="reject"
                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:bg-red-700 active:bg-red-900 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Confirm Reject
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
