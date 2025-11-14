<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Loan;
use App\Models\Member;

new class extends Component {
    use WithPagination;

    public $statusFilter = '';

    public function mount()
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $member = Member::where('nim', auth()->user()->nim)->first();
        
        if (!$member) {
            return [
                'loans' => collect(),
                'member' => null,
                'pendingCount' => 0,
                'activeCount' => 0,
                'completedCount' => 0,
            ];
        }

        $query = Loan::where('nim', $member->nim)
            ->with(['loaningDetails.book', 'return'])
            ->when($this->statusFilter, function ($query) {
                $query->where('loan_status', $this->statusFilter);
            })
            ->orderBy('created_at', 'desc');

        return [
            'loans' => $query->paginate(10),
            'member' => $member,
            'pendingCount' => Loan::where('nim', $member->nim)->where('loan_status', 'pending')->count(),
            'activeCount' => Loan::where('nim', $member->nim)->where('loan_status', 'approved')->count(),
            'completedCount' => Loan::where('nim', $member->nim)->where('loan_status', 'returned')->count(),
        ];
    }
}; ?>

<div title="__('My Loans')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('My Loans') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('View your loan history and current loans') }}</p>
            </div>
            <flux:button :href="route('student.loans.create')" wire:navigate icon="plus" variant="primary">
                {{ __('Request New Loan') }}
            </flux:button>
        </div>

        @if(!$member)
            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <p class="text-sm text-yellow-800 dark:text-yellow-400">
                    {{ __('Your member profile is not complete. Please contact the library administrator.') }}
                </p>
            </div>
        @else
            <!-- Statistics Cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-yellow-800 dark:text-yellow-400">{{ __('Pending') }}</p>
                            <p class="mt-1 text-2xl font-bold text-yellow-900 dark:text-yellow-300">{{ $pendingCount }}</p>
                        </div>
                        <flux:icon.clock class="size-8 text-yellow-600 dark:text-yellow-400" />
                    </div>
                </div>

                <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-800 dark:text-green-400">{{ __('Active') }}</p>
                            <p class="mt-1 text-2xl font-bold text-green-900 dark:text-green-300">{{ $activeCount }}</p>
                        </div>
                        <flux:icon.check-circle class="size-8 text-green-600 dark:text-green-400" />
                    </div>
                </div>

                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-800 dark:text-blue-400">{{ __('Completed') }}</p>
                            <p class="mt-1 text-2xl font-bold text-blue-900 dark:text-blue-300">{{ $completedCount }}</p>
                        </div>
                        <flux:icon.archive-box class="size-8 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:select wire:model.live="statusFilter">
                    <option value="">{{ __('All Status') }}</option>
                    <option value="pending">{{ __('Pending') }}</option>
                    <option value="approved">{{ __('Active') }}</option>
                    <option value="returned">{{ __('Returned') }}</option>
                    <option value="overdue">{{ __('Overdue') }}</option>
                </flux:select>
            </div>

            <!-- Loans List -->
            <div class="space-y-4">
                @forelse($loans as $loan)
                    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3">
                                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan') }} #{{ $loan->id }}</h3>
                                    <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : ($loan->loan_status === 'pending' ? 'yellow' : ($loan->loan_status === 'returned' ? 'blue' : 'red'))">
                                        {{ ucfirst($loan->loan_status) }}
                                    </flux:badge>
                                </div>
                                
                                <div class="mt-2 grid gap-2 text-sm md:grid-cols-3">
                                    <div>
                                        <p class="text-zinc-600 dark:text-zinc-400">{{ __('Loan Date') }}</p>
                                        <p class="font-medium text-zinc-900 dark:text-white">{{ $loan->date_loan->format('M d, Y') }}</p>
                                    </div>
                                    @if($loan->return_date)
                                        <div>
                                            <p class="text-zinc-600 dark:text-zinc-400">{{ __('Due Date') }}</p>
                                            <p class="font-medium text-zinc-900 dark:text-white">{{ $loan->return_date->format('M d, Y') }}</p>
                                        </div>
                                    @endif
                                    @if($loan->return)
                                        <div>
                                            <p class="text-zinc-600 dark:text-zinc-400">{{ __('Returned') }}</p>
                                            <p class="font-medium text-zinc-900 dark:text-white">{{ $loan->return->return_date->format('M d, Y') }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-4">
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Books') }}:</p>
                                    <div class="mt-2 space-y-2">
                                        @foreach($loan->loaningDetails as $detail)
                                            <div class="flex items-center gap-2 text-sm">
                                                <flux:icon.book-open class="size-4 text-zinc-400" />
                                                <span class="text-zinc-900 dark:text-white">{{ $detail->book->title }}</span>
                                                <span class="text-zinc-600 dark:text-zinc-400">(x{{ $detail->amount }})</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                @if($loan->return && $loan->return->day_late > 0)
                                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-900/50 dark:bg-red-900/10">
                                        <p class="text-sm text-red-800 dark:text-red-400">
                                            {{ __('Returned') }} {{ $loan->return->day_late }} {{ __('days late') }} • 
                                            {{ __('Late fee') }}: Rp {{ number_format($loan->return->charge, 0, ',', '.') }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            <flux:button :href="route('student.loans.show', $loan)" wire:navigate size="sm" variant="ghost" icon="eye">
                                {{ __('View') }}
                            </flux:button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                        <flux:icon.clipboard-document-list class="mx-auto size-12 text-zinc-400" />
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('No loans found.') }}</p>
                        <flux:button :href="route('student.loans.create')" wire:navigate class="mt-4" variant="primary" icon="plus">
                            {{ __('Request Your First Loan') }}
                        </flux:button>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($loans->hasPages())
                <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                    {{ $loans->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
