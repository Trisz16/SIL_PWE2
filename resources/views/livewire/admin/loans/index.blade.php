<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Loan;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $statusFilter = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public function mount()
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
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
        $query = Loan::with(['member', 'confirmedBy', 'loaningDetails'])
            ->when($this->search, function ($query) {
                $query->whereHas('member', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('nim', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->statusFilter, function ($query) {
                $query->where('loan_status', $this->statusFilter);
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'loans' => $query->paginate(10),
            'pendingCount' => Loan::where('loan_status', 'pending')->count(),
            'approvedCount' => Loan::where('loan_status', 'approved')->count(),
            'overdueCount' => Loan::where('loan_status', 'overdue')->count(),
        ];
    }
}; ?>

<div title="__('Loans Management')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Loans Management') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage book loans and requests') }}</p>
            </div>
            <flux:button :href="route('admin.loans.create')" wire:navigate icon="plus" variant="primary">
                {{ __('Create New Loan') }}
            </flux:button>
        </div>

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
                        <p class="text-sm font-medium text-green-800 dark:text-green-400">{{ __('Approved') }}</p>
                        <p class="mt-1 text-2xl font-bold text-green-900 dark:text-green-300">{{ $approvedCount }}</p>
                    </div>
                    <flux:icon.check-circle class="size-8 text-green-600 dark:text-green-400" />
                </div>
            </div>

            <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-red-800 dark:text-red-400">{{ __('Overdue') }}</p>
                        <p class="mt-1 text-2xl font-bold text-red-900 dark:text-red-300">{{ $overdueCount }}</p>
                    </div>
                    <flux:icon.exclamation-triangle class="size-8 text-red-600 dark:text-red-400" />
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <flux:input wire:model.live="search" placeholder="Search by member name or NIM..." icon="magnifying-glass" />
                </div>
                <div>
                    <flux:select wire:model.live="statusFilter">
                        <option value="">{{ __('All Status') }}</option>
                        <option value="pending">{{ __('Pending') }}</option>
                        <option value="approved">{{ __('Approved') }}</option>
                        <option value="returned">{{ __('Returned') }}</option>
                        <option value="overdue">{{ __('Overdue') }}</option>
                    </flux:select>
                </div>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('ID') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Member') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Loan Date') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Return Date') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Books') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($loans as $loan)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">#{{ $loan->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $loan->member->name }}</div>
                                    <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->member->nim }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->date_loan->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $loan->return_date ? $loan->return_date->format('M d, Y') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->loaningDetails->count() }} {{ __('books') }}</td>
                                <td class="px-4 py-3">
                                    <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : ($loan->loan_status === 'pending' ? 'yellow' : ($loan->loan_status === 'returned' ? 'blue' : 'red'))">
                                        {{ ucfirst($loan->loan_status) }}
                                    </flux:badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button :href="route('admin.loans.show', $loan)" wire:navigate size="sm" variant="ghost" icon="eye">
                                            {{ __('View') }}
                                        </flux:button>
                                        @if($loan->loan_status === 'pending')
                                            <flux:button wire:click="approveLoan({{ $loan->id }})" size="sm" variant="ghost" icon="check" class="text-green-600">
                                                {{ __('Approve') }}
                                            </flux:button>
                                            <flux:button wire:click="rejectLoan({{ $loan->id }})" wire:confirm="Reject this loan request?" size="sm" variant="ghost" icon="x-mark" class="text-red-600">
                                                {{ __('Reject') }}
                                            </flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ __('No loans found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $loans->links() }}
            </div>
        </div>
    </div>
</div>