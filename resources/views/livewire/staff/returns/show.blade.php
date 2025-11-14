<?php

use Livewire\Volt\Component;
use App\Models\ReturnModel;

new class extends Component {
    public ReturnModel $return;

    public function mount(ReturnModel $return)
    {
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }

        $this->return = $return->load(['loan.member', 'loan.loaningDetails.book', 'confirmedBy']);
    }
}; ?>

<div title="__('Return Details')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Return Details') }} #{{ $return->id }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('View return information') }}</p>
            </div>
            <flux:button :href="route('staff.returns.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to Returns') }}
            </flux:button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Return Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Return Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Return ID') }}</p>
                                <p class="mt-1 font-mono text-zinc-900 dark:text-white">#{{ $return->id }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan ID') }}</p>
                                <p class="mt-1 font-mono text-zinc-900 dark:text-white">#{{ $return->loan_id }}</p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Return Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->return_date->format('F d, Y') }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Days Late') }}</p>
                                <p class="mt-1">
                                    @if($return->day_late > 0)
                                        <flux:badge color="red">{{ $return->day_late }} {{ __('days') }}</flux:badge>
                                    @else
                                        <flux:badge color="green">{{ __('On time') }}</flux:badge>
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if($return->charge > 0)
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Late Fee') }}</p>
                                <p class="mt-1 text-2xl font-bold text-red-600 dark:text-red-400">Rp {{ number_format($return->charge, 0, ',', '.') }}</p>
                            </div>
                        @endif

                        @if($return->note)
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Notes') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->note }}</p>
                            </div>
                        @endif

                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Processed By') }}</p>
                            <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->confirmedBy->name }}</p>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Processed On') }}</p>
                            <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $return->created_at->format('F d, Y \a\t H:i') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Member Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Member Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Name') }}</p>
                            <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">{{ $return->loan->member->name }}</p>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('NIM') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->loan->member->nim }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Major') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->loan->member->major }}</p>
                            </div>
                        </div>
                        <div class="pt-3">
                            <flux:button :href="route('staff.members.show', $return->loan->member)" wire:navigate size="sm" variant="ghost" icon="eye">
                                {{ __('View Member Profile') }}
                            </flux:button>
                        </div>
                    </div>
                </div>

                <!-- Loan Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Original Loan Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->loan->date_loan->format('F d, Y') }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Due Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $return->loan->return_date->format('F d, Y') }}</p>
                            </div>
                        </div>
                        <div class="pt-3">
                            <flux:button :href="route('staff.loans.show', $return->loan)" wire:navigate size="sm" variant="ghost" icon="eye">
                                {{ __('View Loan Details') }}
                            </flux:button>
                        </div>
                    </div>
                </div>

                <!-- Returned Books -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Returned Books') }}</h2>
                    </div>
                    <div class="p-4">
                        <div class="space-y-3">
                            @foreach($return->loan->loaningDetails as $detail)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->book->title }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                            {{ $detail->book->writer }} • {{ $detail->book->category->name }}
                                        </p>
                                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                                            ISBN: {{ $detail->book->isbn }}
                                        </p>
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
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Summary -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Summary') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Books') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $return->loan->loaningDetails->count() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Quantity') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $return->loan->loaningDetails->sum('amount') }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Days Late') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $return->day_late }}</span>
                        </div>
                        <div class="flex items-center justify-between border-t border-zinc-200 pt-3 dark:border-zinc-700">
                            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Late Fee') }}</span>
                            <span class="text-lg font-bold text-red-600 dark:text-red-400">Rp {{ number_format($return->charge, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                @if($return->day_late > 0)
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                        <div class="flex gap-3">
                            <flux:icon.exclamation-triangle class="size-5 text-red-600 dark:text-red-400" />
                            <div class="flex-1">
                                <p class="text-sm font-medium text-red-900 dark:text-red-300">{{ __('Late Return') }}</p>
                                <p class="mt-1 text-sm text-red-800 dark:text-red-400">
                                    {{ __('Returned') }} {{ $return->day_late }} {{ __('days late') }}
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                        <div class="flex gap-3">
                            <flux:icon.check-circle class="size-5 text-green-600 dark:text-green-400" />
                            <div class="flex-1">
                                <p class="text-sm font-medium text-green-900 dark:text-green-300">{{ __('On Time Return') }}</p>
                                <p class="mt-1 text-sm text-green-800 dark:text-green-400">
                                    {{ __('Returned on time') }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Timeline -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Timeline') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="rounded-full bg-blue-100 p-1 dark:bg-blue-900/20">
                                <flux:icon.calendar class="size-4 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Loaned') }}</p>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $return->loan->date_loan->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="rounded-full bg-yellow-100 p-1 dark:bg-yellow-900/20">
                                <flux:icon.clock class="size-4 text-yellow-600 dark:text-yellow-400" />
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Due Date') }}</p>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $return->loan->return_date->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="rounded-full bg-green-100 p-1 dark:bg-green-900/20">
                                <flux:icon.check class="size-4 text-green-600 dark:text-green-400" />
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ __('Returned') }}</p>
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ $return->return_date->format('M d, Y') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
