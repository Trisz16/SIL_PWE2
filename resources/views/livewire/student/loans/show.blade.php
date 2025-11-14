<?php

use Livewire\Volt\Component;
use App\Models\Loan;
use App\Models\Member;

new class extends Component {
    public Loan $loan;

    public function mount(Loan $loan)
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }

        $member = Member::where('nim', auth()->user()->nim)->first();
        
        // Ensure student can only view their own loans
        if (!$member || $loan->nim !== $member->nim) {
            abort(403, 'Unauthorized');
        }

        $this->loan = $loan->load(['member', 'loaningDetails.book', 'return', 'confirmedBy']);
    }
}; ?>

<div title="__('Loan Details')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Loan Details') }} #{{ $loan->id }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('View your loan information') }}</p>
            </div>
            <flux:button :href="route('student.loans.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to My Loans') }}
            </flux:button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Loan Status -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan Status') }}</h2>
                        <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : ($loan->loan_status === 'pending' ? 'yellow' : ($loan->loan_status === 'returned' ? 'blue' : 'red'))" size="lg">
                            {{ ucfirst($loan->loan_status) }}
                        </flux:badge>
                    </div>

                    @if($loan->loan_status === 'pending')
                        <div class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 p-3 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                            <p class="text-sm text-yellow-800 dark:text-yellow-400">
                                {{ __('Your loan request is pending approval from the library administrator.') }}
                            </p>
                        </div>
                    @elseif($loan->loan_status === 'approved')
                        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-3 dark:border-green-900/50 dark:bg-green-900/10">
                            <p class="text-sm text-green-800 dark:text-green-400">
                                {{ __('Your loan has been approved. Please return the books by the due date.') }}
                            </p>
                        </div>
                    @elseif($loan->loan_status === 'returned')
                        <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 p-3 dark:border-blue-900/50 dark:bg-blue-900/10">
                            <p class="text-sm text-blue-800 dark:text-blue-400">
                                {{ __('This loan has been completed and books have been returned.') }}
                            </p>
                        </div>
                    @elseif($loan->loan_status === 'overdue')
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-900/50 dark:bg-red-900/10">
                            <p class="text-sm text-red-800 dark:text-red-400">
                                {{ __('This loan is overdue. Please return the books as soon as possible to avoid additional late fees.') }}
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Loan Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->date_loan->format('F d, Y') }}</p>
                            </div>
                            @if($loan->return_date)
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Due Date') }}</p>
                                    <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->return_date->format('F d, Y') }}</p>
                                </div>
                            @endif
                        </div>

                        @if($loan->return_date && $loan->loan_status === 'approved')
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Days Remaining') }}</p>
                                <p class="mt-1 text-lg font-bold text-zinc-900 dark:text-white">
                                    {{ max(0, now()->diffInDays($loan->return_date, false)) }} {{ __('days') }}
                                </p>
                            </div>
                        @endif

                        @if($loan->confirmedBy)
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Approved By') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->confirmedBy->name }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Borrowed Books -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Borrowed Books') }}</h2>
                    </div>
                    <div class="p-4">
                        <div class="space-y-3">
                            @foreach($loan->loaningDetails as $detail)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->book->title }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            {{ $detail->book->writer }} • {{ $detail->book->category->name }}
                                        </p>
                                        @if($detail->book->location)
                                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-500">
                                                <flux:icon.map-pin class="inline size-3" /> {{ $detail->book->location }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Quantity') }}</p>
                                        <p class="text-lg font-bold text-zinc-900 dark:text-white">{{ $detail->amount }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Return Information -->
                @if($loan->return)
                    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Return Information') }}</h2>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Return Date') }}</p>
                                    <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->return->return_date->format('F d, Y') }}</p>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Days Late') }}</p>
                                    <p class="mt-1">
                                        @if($loan->return->day_late > 0)
                                            <flux:badge color="red">{{ $loan->return->day_late }} {{ __('days') }}</flux:badge>
                                        @else
                                            <flux:badge color="green">{{ __('On time') }}</flux:badge>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if($loan->return->charge > 0)
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Late Fee') }}</p>
                                    <p class="mt-1 text-2xl font-bold text-red-600 dark:text-red-400">Rp {{ number_format($loan->return->charge, 0, ',', '.') }}</p>
                                </div>
                            @endif
                            @if($loan->return->note)
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Notes') }}</p>
                                    <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->return->note }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Summary -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Summary') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Books') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $loan->loaningDetails->count() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Quantity') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $loan->loaningDetails->sum('amount') }}</span>
                        </div>
                        @if($loan->return_date && $loan->loan_status === 'approved')
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Days Until Due') }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">
                                    {{ max(0, now()->diffInDays($loan->return_date, false)) }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Timeline -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Timeline') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="rounded-full bg-blue-100 p-1 dark:bg-blue-900/20">
                                <flux:icon.calendar class="size-4 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Requested') }}</p>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $loan->created_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                        @if($loan->loan_status !== 'pending')
                            <div class="flex items-start gap-3">
                                <div class="rounded-full bg-green-100 p-1 dark:bg-green-900/20">
                                    <flux:icon.check class="size-4 text-green-600 dark:text-green-400" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Approved') }}</p>
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $loan->date_loan->format('M d, Y') }}</p>
                                </div>
                            </div>
                        @endif
                        @if($loan->return_date)
                            <div class="flex items-start gap-3">
                                <div class="rounded-full bg-yellow-100 p-1 dark:bg-yellow-900/20">
                                    <flux:icon.clock class="size-4 text-yellow-600 dark:text-yellow-400" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Due Date') }}</p>
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $loan->return_date->format('M d, Y') }}</p>
                                </div>
                            </div>
                        @endif
                        @if($loan->return)
                            <div class="flex items-start gap-3">
                                <div class="rounded-full bg-blue-100 p-1 dark:bg-blue-900/20">
                                    <flux:icon.arrow-uturn-left class="size-4 text-blue-600 dark:text-blue-400" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Returned') }}</p>
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $loan->return->return_date->format('M d, Y') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Quick Actions') }}</h3>
                    <div class="space-y-2">
                        <flux:button :href="route('student.loans.index')" wire:navigate class="w-full" variant="ghost" icon="clipboard-document-list">
                            {{ __('My Loans') }}
                        </flux:button>
                        @if($loan->loan_status !== 'returned')
                            <flux:button :href="route('student.loans.create')" wire:navigate class="w-full" variant="primary" icon="plus">
                                {{ __('New Request') }}
                            </flux:button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
