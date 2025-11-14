<?php

use Livewire\Volt\Component;
use App\Models\Loan;

new class extends Component {
    public Loan $loan;

    public function mount(Loan $loan)
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }

        $this->loan = $loan->load(['member', 'confirmedBy', 'loaningDetails.book', 'return']);
    }

    public function approveLoan()
    {
        $this->loan->update([
            'loan_status' => 'approved',
            'id_user' => auth()->id(),
        ]);
        
        session()->flash('success', 'Loan approved successfully!');
    }

    public function rejectLoan()
    {
        // Return books to stock
        foreach ($this->loan->loaningDetails as $detail) {
            $detail->book->increment('stock', $detail->amount);
        }
        
        $this->loan->update(['loan_status' => 'rejected']);
        
        session()->flash('success', 'Loan rejected and books returned to stock.');
    }
}; ?>

<div title="__('Loan Details')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Loan Details') }} #{{ $loan->id }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('View loan information and manage status') }}</p>
            </div>
            <flux:button :href="route('admin.loans.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to Loans') }}
            </flux:button>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Loan Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan ID') }}</p>
                                <p class="mt-1 font-mono text-zinc-900 dark:text-white">#{{ $loan->id }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Status') }}</p>
                                <p class="mt-1">
                                    <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : ($loan->loan_status === 'pending' ? 'yellow' : ($loan->loan_status === 'returned' ? 'blue' : 'red'))">
                                        {{ ucfirst($loan->loan_status) }}
                                    </flux:badge>
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Loan Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->date_loan->format('F d, Y') }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Return Date') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">
                                    {{ $loan->return_date ? $loan->return_date->format('F d, Y') : '-' }}
                                </p>
                            </div>
                        </div>

                        @if($loan->confirmedBy)
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Confirmed By') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->confirmedBy->name }}</p>
                            </div>
                        @endif

                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Created') }}</p>
                            <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $loan->created_at->format('F d, Y \a\t H:i') }}</p>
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
                            <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">{{ $loan->member->name }}</p>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('NIM') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->member->nim }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Major') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->member->major }}</p>
                            </div>
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Email') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->member->email }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Phone') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $loan->member->no_hp }}</p>
                            </div>
                        </div>
                        <div class="pt-3">
                            <flux:button :href="route('admin.members.show', $loan->member)" wire:navigate size="sm" variant="ghost" icon="eye">
                                {{ __('View Member Profile') }}
                            </flux:button>
                        </div>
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
                                    <p class="mt-1 text-lg font-bold text-red-600 dark:text-red-400">Rp {{ number_format($loan->return->charge, 0, ',', '.') }}</p>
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
                <!-- Quick Stats -->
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
                        @if($loan->return_date)
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Days Until Due') }}</span>
                                <span class="font-semibold text-zinc-900 dark:text-white">
                                    {{ max(0, now()->diffInDays($loan->return_date, false)) }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Actions -->
                @if($loan->loan_status === 'pending')
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Actions') }}</h3>
                        <div class="space-y-2">
                            <flux:button wire:click="approveLoan" class="w-full" variant="primary" icon="check">
                                {{ __('Approve Loan') }}
                            </flux:button>
                            <flux:button wire:click="rejectLoan" wire:confirm="Are you sure you want to reject this loan?" class="w-full" variant="danger" icon="x-mark">
                                {{ __('Reject Loan') }}
                            </flux:button>
                        </div>
                    </div>
                @endif

                @if($loan->loan_status === 'approved' && !$loan->return)
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Process Return') }}</h3>
                        <flux:button :href="route('admin.returns.create')" wire:navigate class="w-full" variant="primary" icon="arrow-uturn-left">
                            {{ __('Create Return') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
