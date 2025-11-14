<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\ReturnModel;

new class extends Component {
    use WithPagination;

    public $search = '';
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

    public function with(): array
    {
        $query = ReturnModel::with(['loan.member', 'confirmedBy'])
            ->when($this->search, function ($query) {
                $query->whereHas('loan.member', function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('nim', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'returns' => $query->paginate(10),
            'totalReturns' => ReturnModel::count(),
            'lateReturns' => ReturnModel::where('day_late', '>', 0)->count(),
            'totalLateFees' => ReturnModel::sum('charge'),
        ];
    }
}; ?>

<div title="__('Returns Management')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Returns Management') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage book returns') }}</p>
            </div>
            <flux:button :href="route('admin.returns.create')" wire:navigate icon="plus" variant="primary">
                {{ __('Process Return') }}
            </flux:button>
        </div>

        <!-- Statistics Cards -->
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Returns') }}</p>
                        <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalReturns }}</p>
                    </div>
                    <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                        <flux:icon.arrow-uturn-left class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Late Returns') }}</p>
                        <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $lateReturns }}</p>
                    </div>
                    <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                        <flux:icon.exclamation-triangle class="size-6 text-red-600 dark:text-red-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Late Fees') }}</p>
                        <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">Rp {{ number_format($totalLateFees, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg bg-yellow-100 p-3 dark:bg-yellow-900/20">
                        <flux:icon.currency-dollar class="size-6 text-yellow-600 dark:text-yellow-400" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:input wire:model.live="search" placeholder="Search by member name or NIM..." icon="magnifying-glass" />
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <!-- Returns Table -->
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('ID') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Member') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Loan Date') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Return Date') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Days Late') }}</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Late Fee') }}</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($returns as $return)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">#{{ $return->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $return->loan->member->name }}</div>
                                    <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $return->loan->member->nim }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $return->loan->date_loan->format('M d, Y') }}</td>
                                <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $return->return_date->format('M d, Y') }}</td>
                                <td class="px-4 py-3">
                                    @if($return->day_late > 0)
                                        <flux:badge color="red">{{ $return->day_late }} {{ __('days') }}</flux:badge>
                                    @else
                                        <flux:badge color="green">{{ __('On time') }}</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">
                                    @if($return->charge > 0)
                                        <span class="text-red-600 dark:text-red-400">Rp {{ number_format($return->charge, 0, ',', '.') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button :href="route('admin.returns.show', $return)" wire:navigate size="sm" variant="ghost" icon="eye">
                                            {{ __('View') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ __('No returns found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $returns->links() }}
            </div>
        </div>
    </div>
</div>
