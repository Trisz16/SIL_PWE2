<?php

use Livewire\Volt\Component;
use App\Models\Loan;
use App\Models\Book;

new class extends Component {
    public $currentLoans = [];
    public $loanHistory = [];
    public $pendingRequests = [];
    public $totalBorrowed = 0;
    public $currentlyBorrowed = 0;
    public $overdueBooks = 0;

    public function mount()
    {
        // Check if user is student
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }

        // Check if user has member profile
        if (!auth()->user()->member) {
            session()->flash('warning', 'Please complete your member profile before requesting loans.');
        }

        $nim = auth()->user()->nim;

        if ($nim) {
            // Get current active loans
            $this->currentLoans = Loan::with(['loaningDetails.book'])
                ->where('nim', $nim)
                ->where('loan_status', 'approved')
                ->whereDoesntHave('return')
                ->get();

            // Get pending loan requests
            $this->pendingRequests = Loan::with(['loaningDetails.book'])
                ->where('nim', $nim)
                ->where('loan_status', 'pending')
                ->get();

            // Get loan history (returned books)
            $this->loanHistory = Loan::with(['loaningDetails.book', 'return'])
                ->where('nim', $nim)
                ->whereHas('return')
                ->latest()
                ->take(5)
                ->get();

            // Statistics
            $this->totalBorrowed = Loan::where('nim', $nim)
                ->where('loan_status', 'approved')
                ->count();
            
            $this->currentlyBorrowed = $this->currentLoans->count();
            
            $this->overdueBooks = Loan::where('nim', $nim)
                ->where('loan_status', 'overdue')
                ->count();
        }
    }
}; ?>

<div title="__('Student Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('My Dashboard') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Welcome back, ') . auth()->user()->name }}</p>
            </div>
            <flux:button :href="route('student.loans.create')" wire:navigate icon="plus" variant="primary">
                {{ __('Request New Loan') }}
            </flux:button>
        </div>

        @if(!auth()->user()->member)
            <!-- Profile Warning -->
            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <div class="flex items-start gap-3">
                    <flux:icon.exclamation-triangle class="size-6 text-yellow-600 dark:text-yellow-400" />
                    <div class="flex-1">
                        <h3 class="font-semibold text-yellow-900 dark:text-yellow-300">{{ __('Complete Your Profile') }}</h3>
                        <p class="mt-1 text-sm text-yellow-800 dark:text-yellow-400">
                            {{ __('You need to complete your member profile before you can request book loans.') }}
                        </p>
                        <flux:button :href="route('profile.edit')" wire:navigate size="sm" class="mt-3" variant="primary">
                            {{ __('Complete Profile') }}
                        </flux:button>
                    </div>
                </div>
            </div>
        @endif

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <!-- Total Borrowed -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Borrowed') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $totalBorrowed }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                        <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <!-- Currently Borrowed -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Currently Borrowed') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $currentlyBorrowed }}</p>
                    </div>
                    <div class="rounded-lg bg-green-100 p-3 dark:bg-green-900/20">
                        <flux:icon.clipboard-document-list class="size-6 text-green-600 dark:text-green-400" />
                    </div>
                </div>
            </div>

            <!-- Overdue Books -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Overdue Books') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $overdueBooks }}</p>
                    </div>
                    <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                        <flux:icon.exclamation-triangle class="size-6 text-red-600 dark:text-red-400" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Requests -->
        @if($pendingRequests->count() > 0)
            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-6 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-yellow-900 dark:text-yellow-300">{{ __('Pending Loan Requests') }}</h2>
                    <flux:badge color="yellow">{{ $pendingRequests->count() }}</flux:badge>
                </div>
                <div class="space-y-3">
                    @foreach($pendingRequests as $request)
                        <div class="rounded-lg border border-yellow-300 bg-white p-4 dark:border-yellow-800 dark:bg-zinc-900">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <p class="font-medium text-zinc-900 dark:text-white">{{ __('Request Date: ') . $request->date_loan->format('M d, Y') }}</p>
                                    <div class="mt-2 space-y-1">
                                        @foreach($request->loaningDetails as $detail)
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                                • {{ $detail->book->title }} ({{ $detail->amount }}x)
                                            </p>
                                        @endforeach
                                    </div>
                                </div>
                                <flux:badge color="yellow">{{ __('Pending') }}</flux:badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Current Loans -->
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Currently Borrowed Books') }}</h2>
            </div>
            <div class="p-4">
                @if($currentLoans->count() > 0)
                    <div class="space-y-3">
                        @foreach($currentLoans as $loan)
                            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <div class="mb-3 flex items-start justify-between">
                                    <div>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Borrowed: ') . $loan->date_loan->format('M d, Y') }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Due: ') . $loan->return_date->format('M d, Y') }}</p>
                                    </div>
                                    @if($loan->return_date->isPast())
                                        <flux:badge color="red">{{ __('Overdue') }}</flux:badge>
                                    @else
                                        <flux:badge color="green">{{ __('Active') }}</flux:badge>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach($loan->loaningDetails as $detail)
                                        <div class="flex items-center gap-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                                            <flux:icon.book-open class="size-5 text-zinc-600 dark:text-zinc-400" />
                                            <div class="flex-1">
                                                <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->book->title }}</p>
                                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $detail->book->writer }}</p>
                                            </div>
                                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ $detail->amount }}x</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-12 text-center">
                        <flux:icon.book-open class="mx-auto size-12 text-zinc-400" />
                        <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('You have no books currently borrowed') }}</p>
                        <flux:button :href="route('student.books.index')" wire:navigate size="sm" class="mt-4" variant="primary">
                            {{ __('Browse Books') }}
                        </flux:button>
                    </div>
                @endif
            </div>
        </div>

        <!-- Loan History -->
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Recent Loan History') }}</h2>
            </div>
            <div class="p-4">
                @if($loanHistory->count() > 0)
                    <div class="space-y-3">
                        @foreach($loanHistory as $loan)
                            <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                <div class="mb-3 flex items-start justify-between">
                                    <div>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Borrowed: ') . $loan->date_loan->format('M d, Y') }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Returned: ') . $loan->return->return_date->format('M d, Y') }}</p>
                                    </div>
                                    @if($loan->return->day_late > 0)
                                        <flux:badge color="red">{{ $loan->return->day_late }} {{ __('days late') }}</flux:badge>
                                    @else
                                        <flux:badge color="green">{{ __('On time') }}</flux:badge>
                                    @endif
                                </div>
                                <div class="space-y-2">
                                    @foreach($loan->loaningDetails as $detail)
                                        <div class="flex items-center gap-3 rounded-lg bg-zinc-50 p-3 dark:bg-zinc-800">
                                            <flux:icon.book-open class="size-5 text-zinc-600 dark:text-zinc-400" />
                                            <div class="flex-1">
                                                <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->book->title }}</p>
                                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $detail->book->writer }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('student.loans.index') }}" class="mt-4 inline-flex text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400" wire:navigate>
                        {{ __('View all history') }} →
                    </a>
                @else
                    <p class="py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No loan history yet') }}</p>
                @endif
            </div>
        </div>

        <!-- Quick Links -->
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-4 text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Quick Links') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <flux:button :href="route('student.books.index')" wire:navigate icon="book-open" variant="outline">
                    {{ __('Browse Books') }}
                </flux:button>
                <flux:button :href="route('student.categories.index')" wire:navigate icon="folder" variant="outline">
                    {{ __('Browse Categories') }}
                </flux:button>
                <flux:button :href="route('profile.edit')" wire:navigate icon="user" variant="outline">
                    {{ __('Edit Profile') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
