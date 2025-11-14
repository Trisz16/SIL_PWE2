<?php

use Livewire\Volt\Component;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\Loan;
use App\Models\ReturnModel;

new class extends Component {
    public $totalBooks = 0;
    public $totalCategories = 0;
    public $totalMembers = 0;
    public $activeLoans = 0;
    public $pendingLoans = 0;
    public $overdueLoans = 0;
    public $pendingReturns = 0;
    public $recentLoans = [];
    public $recentReturns = [];

    public function mount()
    {
        // Check if user is staff
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }

        // Get statistics
        $this->totalBooks = Book::count();
        $this->totalCategories = Category::count();
        $this->totalMembers = Member::count();
        $this->activeLoans = Loan::where('loan_status', 'approved')->count();
        $this->pendingLoans = Loan::where('loan_status', 'pending')->count();
        $this->overdueLoans = Loan::where('loan_status', 'overdue')->count();
        
        // Get recent loans (last 5)
        $this->recentLoans = Loan::with(['member', 'confirmedBy'])
            ->latest()
            ->take(5)
            ->get();

        // Get recent returns (last 5)
        $this->recentReturns = ReturnModel::with(['loan.member', 'confirmedBy'])
            ->latest()
            ->take(5)
            ->get();
    }
}; ?>

<div title="__('Staff Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Staff Dashboard') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Welcome back, ') . auth()->user()->name }}</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <!-- Total Books -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Books') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $totalBooks }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                        <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <!-- Total Categories -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Categories') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $totalCategories }}</p>
                    </div>
                    <div class="rounded-lg bg-purple-100 p-3 dark:bg-purple-900/20">
                        <flux:icon.folder class="size-6 text-purple-600 dark:text-purple-400" />
                    </div>
                </div>
            </div>

            <!-- Total Members -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Members') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $totalMembers }}</p>
                    </div>
                    <div class="rounded-lg bg-green-100 p-3 dark:bg-green-900/20">
                        <flux:icon.users class="size-6 text-green-600 dark:text-green-400" />
                    </div>
                </div>
            </div>

            <!-- Active Loans -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Active Loans') }}</p>
                        <p class="mt-2 text-3xl font-bold text-zinc-900 dark:text-white">{{ $activeLoans }}</p>
                    </div>
                    <div class="rounded-lg bg-orange-100 p-3 dark:bg-orange-900/20">
                        <flux:icon.clipboard-document-list class="size-6 text-orange-600 dark:text-orange-400" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Alert Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <!-- Pending Loans -->
            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-800 dark:text-yellow-400">{{ __('Pending Loan Requests') }}</p>
                        <p class="mt-1 text-2xl font-bold text-yellow-900 dark:text-yellow-300">{{ $pendingLoans }}</p>
                    </div>
                    <flux:icon.clock class="size-8 text-yellow-600 dark:text-yellow-400" />
                </div>
                <a href="{{ route('staff.loans.index') }}" class="mt-3 inline-flex text-sm font-medium text-yellow-700 hover:text-yellow-800 dark:text-yellow-400 dark:hover:text-yellow-300" wire:navigate>
                    {{ __('View all') }} →
                </a>
            </div>

            <!-- Overdue Loans -->
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-800 dark:text-red-400">{{ __('Overdue Loans') }}</p>
                        <p class="mt-1 text-2xl font-bold text-red-900 dark:text-red-300">{{ $overdueLoans }}</p>
                    </div>
                    <flux:icon.exclamation-triangle class="size-8 text-red-600 dark:text-red-400" />
                </div>
                <a href="{{ route('staff.loans.index') }}" class="mt-3 inline-flex text-sm font-medium text-red-700 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300" wire:navigate>
                    {{ __('View all') }} →
                </a>
            </div>

            <!-- Pending Returns -->
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-800 dark:text-blue-400">{{ __('Pending Returns') }}</p>
                        <p class="mt-1 text-2xl font-bold text-blue-900 dark:text-blue-300">{{ $pendingReturns }}</p>
                    </div>
                    <flux:icon.arrow-uturn-left class="size-8 text-blue-600 dark:text-blue-400" />
                </div>
                <a href="{{ route('staff.returns.index') }}" class="mt-3 inline-flex text-sm font-medium text-blue-700 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300" wire:navigate>
                    {{ __('View all') }} →
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="grid gap-4 lg:grid-cols-2">
            <!-- Recent Loans -->
            <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Recent Loans') }}</h2>
                </div>
                <div class="p-4">
                    @if($recentLoans->count() > 0)
                        <div class="space-y-3">
                            @foreach($recentLoans as $loan)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $loan->member->name }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->date_loan->format('M d, Y') }}</p>
                                    </div>
                                    <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : ($loan->loan_status === 'pending' ? 'yellow' : 'red')">
                                        {{ ucfirst($loan->loan_status) }}
                                    </flux:badge>
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ route('staff.loans.index') }}" class="mt-4 inline-flex text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400" wire:navigate>
                            {{ __('View all loans') }} →
                        </a>
                    @else
                        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No recent loans') }}</p>
                    @endif
                </div>
            </div>

            <!-- Recent Returns -->
            <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Recent Returns') }}</h2>
                </div>
                <div class="p-4">
                    @if($recentReturns->count() > 0)
                        <div class="space-y-3">
                            @foreach($recentReturns as $return)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div class="flex-1">
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $return->loan->member->name }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $return->return_date->format('M d, Y') }}</p>
                                    </div>
                                    @if($return->day_late > 0)
                                        <flux:badge color="red">{{ $return->day_late }} {{ __('days late') }}</flux:badge>
                                    @else
                                        <flux:badge color="green">{{ __('On time') }}</flux:badge>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <a href="{{ route('staff.returns.index') }}" class="mt-4 inline-flex text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400" wire:navigate>
                            {{ __('View all returns') }} →
                        </a>
                    @else
                        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No recent returns') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="mb-4 text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Quick Actions') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <flux:button :href="route('staff.books.create')" wire:navigate icon="plus" variant="primary">
                    {{ __('Add New Book') }}
                </flux:button>
                <flux:button :href="route('staff.members.index')" wire:navigate icon="users" variant="primary">
                    {{ __('View Members') }}
                </flux:button>
                <flux:button :href="route('staff.loans.create')" wire:navigate icon="clipboard-document-list" variant="primary">
                    {{ __('Create Loan') }}
                </flux:button>
                <flux:button :href="route('staff.returns.create')" wire:navigate icon="arrow-uturn-left" variant="primary">
                    {{ __('Process Return') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
