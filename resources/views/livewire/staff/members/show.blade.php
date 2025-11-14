<?php

use Livewire\Volt\Component;
use App\Models\Member;

new class extends Component {
    // You can use a dedicated layout for Volt pages like this:
    // public static string $layout = 'layouts.app';

    public Member $member;

    public function mount(Member $member)
    {
        // Safety check for role (good practice)
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }

        // Load relations and set member property
        $this->member = $member->load(['user', 'loans.loaningDetails.book']);
    }

    public function deleteMember()
    {
        if ($this->member->loans()->whereIn('loan_status', ['pending', 'approved'])->count() > 0) {
            session()->flash('error', 'Cannot delete member with active loans.');
            return;
        }
        
        if ($this->member->user) {
            $this->member->user->delete();
        }
        
        $this->member->delete();
        
        session()->flash('success', 'Member deleted successfully!');
        
        return redirect()->route('staff.members.index');
    }

    public function with(): array
    {
        return [
            'activeLoans' => $this->member->loans()->whereIn('loan_status', ['pending', 'approved'])->with('loaningDetails.book')->latest()->get(),
            'loanHistory' => $this->member->loans()->whereIn('loan_status', ['returned', 'overdue'])->latest()->take(10)->get(),
            'totalLoans' => $this->member->loans()->count(),
            'activeLoansCount' => $this->member->loans()->whereIn('loan_status', ['pending', 'approved'])->count(),
            // Pass the member name as a title variable for use in the layout
            'title' => $this->member->name, 
        ];
    }
}; ?>

<!-- The content below now has a single root element: the outermost <div> -->
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ $member->name }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Member Details') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <flux:button :href="route('staff.members.edit', $member)" wire:navigate variant="primary" icon="pencil">
                {{ __('Edit Member') }}
            </flux:button>
            <flux:button wire:click="deleteMember" wire:confirm="Are you sure you want to delete this member?" variant="danger" icon="trash">
                {{ __('Delete') }}
            </flux:button>
            <flux:button :href="route('staff.members.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back') }}
            </flux:button>
        </div>
    </div>

    <!-- Conditional Flash Messages (Still work fine as they are children of the root div) -->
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

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Member Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information -->
            <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Member Information') }}</h2>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('NIM') }}</p>
                            <p class="mt-1 font-mono text-zinc-900 dark:text-white">{{ $member->nim }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Major') }}</p>
                            <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->major }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Full Name') }}</p>
                        <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">{{ $member->name }}</p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Email') }}</p>
                            <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->email }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Phone') }}</p>
                            <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->no_hp }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Address') }}</p>
                        <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->address }}</p>
                    </div>

                    <div>
                        <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Member Since') }}</p>
                        <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $member->created_at->format('F d, Y') }}</p>
                    </div>
                </div>
            </div>

            <!-- User Account Info -->
            @if($member->user)
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('User Account') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Username') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $member->user->username }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Status') }}</p>
                                <p class="mt-1">
                                    <flux:badge :color="$member->user->status === 'active' ? 'green' : 'red'">
                                        {{ ucfirst($member->user->status) }}
                                    </flux:badge>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-4 dark:border-yellow-900/50 dark:bg-yellow-900/10">
                    <p class="text-sm text-yellow-800 dark:text-yellow-400">{{ __('This member does not have a user account yet.') }}</p>
                </div>
            @endif

            <!-- Active Loans -->
            <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Active Loans') }}</h2>
                </div>
                <div class="p-4">
                    @if($activeLoans->count() > 0)
                        <div class="space-y-3">
                            @foreach($activeLoans as $loan)
                                <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div class="flex items-center justify-between mb-2">
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->date_loan->format('M d, Y') }}</p>
                                        <flux:badge :color="$loan->loan_status === 'approved' ? 'green' : 'yellow'">
                                            {{ ucfirst($loan->loan_status) }}
                                        </flux:badge>
                                    </div>
                                    <div class="space-y-1">
                                        @foreach($loan->loaningDetails as $detail)
                                            <p class="text-sm text-zinc-900 dark:text-white">• {{ $detail->book->title }}</p>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No active loans') }}</p>
                    @endif
                </div>
            </div>

            <!-- Loan History -->
            <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Loan History') }}</h2>
                </div>
                <div class="p-4">
                    @if($loanHistory->count() > 0)
                        <div class="space-y-3">
                            @foreach($loanHistory as $loan)
                                <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                    <div>
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $loan->date_loan->format('M d, Y') }}</p>
                                        <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $loan->loaningDetails->count() }} {{ __('books') }}</p>
                                    </div>
                                    <flux:badge :color="$loan->loan_status === 'returned' ? 'green' : 'red'">
                                        {{ ucfirst($loan->loan_status) }}
                                    </flux:badge>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No loan history') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Statistics -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Statistics') }}</h3>
                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Loans') }}</span>
                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $totalLoans }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Active Loans') }}</span>
                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $activeLoansCount }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Quick Actions') }}</h3>
                <div class="space-y-2">
                    <flux:button :href="route('staff.members.edit', $member)" wire:navigate class="w-full" variant="primary" icon="pencil">
                        {{ __('Edit Member') }}
                    </flux:button>
                    <flux:button :href="route('staff.loans.create')" wire:navigate class="w-full" variant="ghost" icon="clipboard-document-list">
                        {{ __('Create Loan') }}
                    </flux:button>
                </div>
            </div>
        </div>
    </div>
</div>