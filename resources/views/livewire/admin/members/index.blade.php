<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Member;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    // Specify the layout here, rather than wrapping the view in the layout component tag.
    // Assuming 'layouts.app' is the correct layout name.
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

    public function sortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function deleteMember($nim)
    {
        $member = Member::findOrFail($nim);
        
        // Check if member has active loans
        if ($member->loans()->whereIn('loan_status', ['pending', 'approved'])->count() > 0) {
            session()->flash('error', 'Cannot delete member with active loans. Please complete or cancel the loans first.');
            return;
        }
        
        // Delete associated user account if exists
        if ($member->user) {
            $member->user->delete();
        }
        
        $member->delete();
        
        session()->flash('success', 'Member deleted successfully!');
    }

    public function with(): array
    {
        $query = Member::with('user')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('nim', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%')
                      ->orWhere('major', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'members' => $query->paginate(10),
            'totalMembers' => Member::count(),
            'activeMembers' => Member::whereHas('user', function ($q) {
                $q->where('status', 'active');
            })->count(),
        ];
    }
}; ?>

<!-- The entire content must be wrapped in a single root element -->
<div class="flex h-full w-full flex-1 flex-col gap-6" title="{{ __('Members Management') }}">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Members Management') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage library members') }}</p>
        </div>
        <flux:button :href="route('admin.members.create')" wire:navigate icon="plus" variant="primary">
            {{ __('Add New Member') }}
        </flux:button>
    </div>

    <!-- Statistics Cards -->
    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Members') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalMembers }}</p>
                </div>
                <div class="rounded-lg bg-green-100 p-3 dark:bg-green-900/20">
                    <flux:icon.users class="size-6 text-green-600 dark:text-green-400" />
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Active Members') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $activeMembers }}</p>
                </div>
                <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                    <flux:icon.user-circle class="size-6 text-blue-600 dark:text-blue-400" />
                </div>
            </div>
        </div>
    </div>

    <!-- Search -->
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:input wire:model.live="search" placeholder="Search by name, NIM, email, or major..." icon="magnifying-glass" />
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
            <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900/50 dark:bg-red-900/10">
            <p class="text-sm text-red-800 dark:text-red-400">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Members Table -->
    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('nim')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('NIM') }}
                                @if($sortBy === 'nim')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('name')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Name') }}
                                @if($sortBy === 'name')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('major')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Major') }}
                                @if($sortBy === 'major')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Contact') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Status') }}</th>
                        <th class="px-4 py-3 text-right text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($members as $member)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                            <td class="px-4 py-3 text-sm font-medium text-zinc-900 dark:text-white">{{ $member->nim }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $member->name }}</div>
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $member->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $member->major }}</td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $member->no_hp }}</td>
                            <td class="px-4 py-3">
                                @if($member->user)
                                    <flux:badge :color="$member->user->status === 'active' ? 'green' : 'red'">
                                        {{ ucfirst($member->user->status) }}
                                    </flux:badge>
                                @else
                                    <flux:badge color="zinc">{{ __('No Account') }}</flux:badge>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button :href="route('admin.members.show', $member)" wire:navigate size="sm" variant="ghost" icon="eye">
                                        {{ __('View') }}
                                    </flux:button>
                                    <flux:button :href="route('admin.members.edit', $member)" wire:navigate size="sm" variant="ghost" icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <flux:button wire:click="deleteMember('{{ $member->nim }}')" wire:confirm="Are you sure you want to delete this member?" size="sm" variant="ghost" icon="trash" class="text-red-600 hover:text-red-700">
                                        {{ __('Delete') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                {{ __('No members found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
            {{ $members->links() }}
        </div>
    </div>
</div>