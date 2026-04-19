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

        session()->flash('message', 'Leave request cancelled successfully.');
        $this->loadRequests();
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
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-semibold text-gray-800">{{ __('My Leave Requests') }}</h2>
            <a href="{{ route('leave.apply') }}" wire:navigate
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                Apply for Leave
            </a>
        </div>

        @if (session()->has('message'))
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
                {{ session('message') }}
            </div>
        @endif

        <!-- Filter -->
        <div class="mb-4">
            <label for="filter" class="block text-sm font-medium text-gray-700 mb-2">Filter by Status</label>
            <select wire:model="filter" id="filter"
                class="block w-full sm:w-auto rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="all">All Requests</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>

        <!-- Requests List -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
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
                                <tr>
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
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $this->getStatusColor($request['status']) }}">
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
                                                class="text-red-600 hover:text-red-900">
                                                Cancel
                                            </button>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-6 text-center text-gray-500">
                    <p class="text-lg">No leave requests found.</p>
                    <p class="mt-2 text-sm">Apply for your first leave!</p>
                </div>
            @endif
        </div>
    </div>
</div>
