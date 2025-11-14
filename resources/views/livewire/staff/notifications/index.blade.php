<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Loan;
use App\Models\ReturnModel;

new class extends Component {
    use WithPagination;

    public $filter = 'all'; // all, loans, returns
    public $search = '';

    public function mount()
    {
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilter()
    {
        $this->resetPage();
    }

    public function approveLoan($id)
    {
        $loan = Loan::findOrFail($id);
        $loan->update([
            'loan_status' => 'approved',
            'id_user' => auth()->id(),
        ]);
        
        session()->flash('success', 'Loan approved successfully!');
    }

    public function rejectLoan($id)
    {
        $loan = Loan::findOrFail($id);
        $loan->update(['loan_status' => 'rejected']);
        
        session()->flash('success', 'Loan rejected successfully!');
    }

    public function with(): array
    {
        $pendingLoans = collect();
        $pendingReturns = collect();

        if ($this->filter === 'all' || $this->filter === 'loans') {
            $pendingLoans = Loan::with(['member', 'loaningDetails.book'])
                ->where('loan_status', 'pending')
                ->when($this->search, function ($query) {
                    $query->whereHas('member', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('nim', 'like', '%' . $this->search . '%');
                    });
                })
                ->latest()
                ->get();
        }

        if ($this->filter === 'all' || $this->filter === 'returns') {
            // Get loans that are approved but not yet returned (potential return requests)
            $pendingReturns = Loan::with(['member', 'loaningDetails.book'])
                ->where('loan_status', 'approved')
                ->whereDoesntHave('return')
                ->when($this->search, function ($query) {
                    $query->whereHas('member', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%')
                          ->orWhere('nim', 'like', '%' . $this->search . '%');
                    });
                })
                ->latest()
                ->get();
        }

        // Combine and sort by created_at
        $notifications = $pendingLoans->concat($pendingReturns)->sortByDesc('created_at');

        return [
            'notifications' => $notifications,
            'pendingLoansCount' => Loan::where('loan_status', 'pending')->count(),
            'activeLoansCount' => Loan::where('loan_status', 'approved')->whereDoesntHave('return')->count(),
            'overdueCount' => Loan::where('loan_status', 'overdue')->count(),
        ];
    }
}; ?>

<div title="__('Notifications')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Notifications') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage loan and return requests') }}</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-yellow-800 dark:text-yellow-400">{{ __('Pending Loans') }}</p>
                        <p class="mt-1 text-2xl font-bold text-yellow-900 dark:text-yellow-300">{{ $pendingLoansCount }}</p>
                    </div>
                    <div class="rounded-lg bg-yellow-100 p-3 dark:bg-yellow-900/20">
                        <flux:icon.clock class="size-6 text-yellow-600 dark:text-yellow-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-blue-800 dark:text-blue-400">{{ __('Active Loans') }}</p>
                        <p class="mt-1 text-2xl font-bold text-blue-900 dark:text-blue-300">{{ $activeLoansCount }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                        <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-800 dark:text-red-400">{{ __('Overdue') }}</p>
                        <p class="mt-1 text-2xl font-bold text-red-900 dark:text-red-300">{{ $overdueCount }}</p>
                    </div>
                    <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                        <flux:icon.exclamation-triangle class="size-6 text-red-600 dark:text-red-400" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <flux:input wire:model.live="search" placeholder="Search by member name or NIM..." icon="magnifying-glass" />
                </div>
                <div>
                    <flux:select wire:model.live="filter">
                        <option value="all">{{ __('All Notifications') }}</option>
                        <option value="loans">{{ __('Loan Requests') }}</option>
                        <option value="returns">{{ __('Active Loans') }}</option>
                    </flux:select>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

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
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('New Loan Request') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Pending approval') }}</p>
                                    </div>
                                @else
                                    <div class="rounded-lg bg-blue-100 p-2 dark:bg-blue-900/20">
                                        <flux:icon.arrow-uturn-left class="size-5 text-blue-600 dark:text-blue-400" />
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-zinc-900 dark:text-white">{{ __('Active Loan') }}</h3>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Awaiting return') }}</p>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 space-y-2">
                                <div class="flex items-center gap-2 text-sm">
                                    <flux:icon.user class="size-4 text-zinc-400" />
                                    <span class="font-medium text-zinc-900 dark:text-white">{{ $notification->member->name }}</span>
                                    <span class="text-zinc-600 dark:text-zinc-400">({{ $notification->member->nim }})</span>
                                </div>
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
                        </div>

                        <!-- Actions -->
                        <div class="ml-4 flex flex-col gap-2">
                            @if($notification->loan_status === 'pending')
                                <flux:button wire:click="approveLoan({{ $notification->id }})" size="sm" variant="primary" icon="check">
                                    {{ __('Approve') }}
                                </flux:button>
                                <flux:button wire:click="rejectLoan({{ $notification->id }})" wire:confirm="Reject this loan request?" size="sm" variant="danger" icon="x-mark">
                                    {{ __('Reject') }}
                                </flux:button>
                            @else
                                <flux:button :href="route('staff.returns.create')" wire:navigate size="sm" variant="primary" icon="arrow-uturn-left">
                                    {{ __('Process Return') }}
                                </flux:button>
                            @endif
                            <flux:button :href="route('staff.loans.show', $notification)" wire:navigate size="sm" variant="ghost" icon="eye">
                                {{ __('View Details') }}
                            </flux:button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-zinc-200 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <flux:icon.bell class="size-8 text-zinc-400" />
                    </div>
                    <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('No notifications') }}</h3>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('All caught up! No pending requests at the moment.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
