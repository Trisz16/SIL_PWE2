<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Loan;

new class extends Component {
    use WithPagination;

    public $filter = 'all'; // all, approved, rejected, overdue

    public function mount()
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatingFilter()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $member = auth()->user()->member;
        
        if (!$member) {
            return [
                'notifications' => collect(),
                'totalLoans' => 0,
                'activeLoans' => 0,
                'overdueLoans' => 0,
            ];
        }

        $query = Loan::with(['loaningDetails.book', 'confirmedBy', 'return'])
            ->where('nim', $member->nim)
            ->when($this->filter !== 'all', function ($query) {
                if ($this->filter === 'overdue') {
                    $query->where('loan_status', 'overdue');
                } else {
                    $query->where('loan_status', $this->filter);
                }
            })
            ->latest();

        return [
            'notifications' => $query->paginate(10),
            'totalLoans' => Loan::where('nim', $member->nim)->count(),
            'activeLoans' => Loan::where('nim', $member->nim)->where('loan_status', 'approved')->whereDoesntHave('return')->count(),
            'overdueLoans' => Loan::where('nim', $member->nim)->where('loan_status', 'overdue')->count(),
        ];
    }
}; ?>

<div title="__('Notifications')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Notifications') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('View your loan status and updates') }}</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Loans') }}</p>
                        <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalLoans }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                        <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-green-800 dark:text-green-400">{{ __('Active Loans') }}</p>
                        <p class="mt-1 text-2xl font-bold text-green-900 dark:text-green-300">{{ $activeLoans }}</p>
                    </div>
                    <div class="rounded-lg bg-green-100 p-3 dark:bg-green-900/20">
                        <flux:icon.check-circle class="size-6 text-green-600 dark:text-green-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-800 dark:text-red-400">{{ __('Overdue') }}</p>
                        <p class="mt-1 text-2xl font-bold text-red-900 dark:text-red-300">{{ $overdueLoans }}</p>
                    </div>
                    <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                        <flux:icon.exclamation-triangle class="size-6 text-red-600 dark:text-red-400" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:select wire:model.live="filter">
                <option value="all">{{ __('All Notifications') }}</option>
                <option value="pending">{{ __('Pending Approval') }}</option>
                <option value="approved">{{ __('Approved') }}</option>
                <option value="rejected">{{ __('Rejected') }}</option>
                <option value="overdue">{{ __('Overdue') }}</option>
                <option value="returned">{{ __('Returned') }}</option>
            </flux:select>
        </div>

        <!-- Notifications List -->
        <div class="space-y-4">
            @forelse($notifications as $notification)
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3">
                                @if($notification->loan_status === 'pending')
                                    <div class="rounded-lg bg-yellow-100 p-2 dark:bg-yellow-900/20">
                                        <flux:icon.clock class="size-5 text-yellow-600 dark:text-yellow-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Loan Request Pending') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Waiting for approval') }}</p>
                                    </div>
                                @elseif($notification->loan_status === 'approved')
                                    <div class="rounded-lg bg-green-100 p-2 dark:bg-green-900/20">
                                        <flux:icon.check-circle class="size-5 text-green-600 dark:text-green-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Loan Approved') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            @if($notification->return)
                                                {{ __('Returned on') }} {{ $notification->return->return_date->format('M d, Y') }}
                                            @else
                                                {{ __('Please return by') }} {{ $notification->return_date ? $notification->return_date->format('M d, Y') : 'N/A' }}
                                            @endif
                                        </p>
                                    </div>
                                @elseif($notification->loan_status === 'rejected')
                                    <div class="rounded-lg bg-red-100 p-2 dark:bg-red-900/20">
                                        <flux:icon.x-circle class="size-5 text-red-600 dark:text-red-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Loan Rejected') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Your request was not approved') }}</p>
                                    </div>
                                @elseif($notification->loan_status === 'overdue')
                                    <div class="rounded-lg bg-red-100 p-2 dark:bg-red-900/20">
                                        <flux:icon.exclamation-triangle class="size-5 text-red-600 dark:text-red-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Loan Overdue') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Please return the books immediately') }}</p>
                                    </div>
                                @else
                                    <div class="rounded-lg bg-blue-100 p-2 dark:bg-blue-900/20">
                                        <flux:icon.arrow-uturn-left class="size-5 text-blue-600 dark:text-blue-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Books Returned') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Thank you for returning on time') }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 space-y-2">
                                <div class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.calendar class="size-4" />
                                    <span>{{ __('Loan Date:') }} {{ $notification->date_loan->format('M d, Y') }}</span>
                                    @if($notification->return_date)
                                        <span class="mx-2">•</span>
                                        <span>{{ __('Return Date:') }} {{ $notification->return_date->format('M d, Y') }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.book-open class="size-4" />
                                    <span>{{ $notification->loaningDetails->count() }} {{ __('book(s)') }}</span>
                                </div>
                                @if($notification->confirmedBy)
                                    <div class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                        <flux:icon.user class="size-4" />
                                        <span>{{ __('Confirmed by:') }} {{ $notification->confirmedBy->name }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Books List -->
                            <div class="mt-4 rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800">
                                <p class="mb-2 text-xs font-semibold uppercase text-zinc-600 dark:text-zinc-400">{{ __('Books') }}</p>
                                <div class="space-y-1">
                                    @foreach($notification->loaningDetails as $detail)
                                        <div class="text-sm text-zinc-900 dark:text-white">
                                            • {{ $detail->book->title }} <span class="text-zinc-600 dark:text-zinc-400">({{ $detail->amount }}x)</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Return Information -->
                            @if($notification->return)
                                <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 dark:border-blue-900/50 dark:bg-blue-900/10">
                                    <p class="mb-2 text-xs font-semibold uppercase text-blue-800 dark:text-blue-400">{{ __('Return Information') }}</p>
                                    <div class="space-y-1 text-sm text-blue-900 dark:text-blue-300">
                                        <div>{{ __('Returned on:') }} {{ $notification->return->return_date->format('M d, Y') }}</div>
                                        @if($notification->return->day_late > 0)
                                            <div class="text-red-600 dark:text-red-400">
                                                {{ __('Days Late:') }} {{ $notification->return->day_late }} {{ __('days') }}
                                            </div>
                                            <div class="text-red-600 dark:text-red-400">
                                                {{ __('Late Fee:') }} Rp {{ number_format($notification->return->charge, 0, ',', '.') }}
                                            </div>
                                        @else
                                            <div class="text-green-600 dark:text-green-400">{{ __('Returned on time') }}</div>
                                        @endif
                                        @if($notification->return->note)
                                            <div class="mt-2 text-zinc-600 dark:text-zinc-400">{{ __('Note:') }} {{ $notification->return->note }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Status Badge -->
                        <div class="ml-4">
                            <flux:badge 
                                :color="$notification->loan_status === 'approved' ? 'green' : 
                                       ($notification->loan_status === 'pending' ? 'yellow' : 
                                       ($notification->loan_status === 'returned' ? 'blue' : 'red'))"
                                size="lg"
                            >
                                {{ ucfirst($notification->loan_status) }}
                            </flux:badge>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="mt-4 flex justify-end">
                        <flux:button :href="route('student.loans.show', $notification)" wire:navigate size="sm" variant="ghost" icon="eye">
                            {{ __('View Details') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-zinc-200 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.bell class="size-8 text-zinc-400" />
                    </div>
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('No notifications') }}</h3>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('You have no loan notifications at the moment.') }}</p>
                    <flux:button :href="route('student.loans.create')" wire:navigate class="mt-4" variant="primary" icon="plus">
                        {{ __('Request a Loan') }}
                    </flux:button>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($notifications->hasPages())
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
