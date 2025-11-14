<?php

use Livewire\Volt\Component;
use App\Models\Book;

new class extends Component {
    public Book $book;

    public function mount(Book $book)
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }

        $this->book = $book->load(['category', 'loaningDetails.loan.member']);
    }

    public function deleteBook()
    {
        $this->book->delete();
        
        session()->flash('success', 'Book deleted successfully!');
        
        return redirect()->route('admin.books.index');
    }

    public function with(): array
    {
        return [
            'currentLoans' => $this->book->loaningDetails()
                ->whereHas('loan', function ($query) {
                    $query->whereIn('loan_status', ['pending', 'approved']);
                })
                ->with(['loan.member'])
                ->latest()
                ->get(),
            'loanHistory' => $this->book->loaningDetails()
                ->whereHas('loan', function ($query) {
                    $query->whereIn('loan_status', ['returned', 'overdue']);
                })
                ->with(['loan.member'])
                ->latest()
                ->take(10)
                ->get(),
        ];
    }
}; ?>

<x-layouts.app :title="$book->title">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ $book->title }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Book Details') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <flux:button :href="route('admin.books.edit', $book)" wire:navigate variant="primary" icon="pencil">
                    {{ __('Edit Book') }}
                </flux:button>
                <flux:button wire:click="deleteBook" wire:confirm="Are you sure you want to delete this book? This action cannot be undone." variant="danger" icon="trash">
                    {{ __('Delete') }}
                </flux:button>
                <flux:button :href="route('admin.books.index')" wire:navigate variant="ghost" icon="arrow-left">
                    {{ __('Back') }}
                </flux:button>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
                <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Book Information -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Information -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Book Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('ISBN') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->isbn }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Category') }}</p>
                                <p class="mt-1">
                                    <flux:badge color="zinc">{{ $book->category->name }}</flux:badge>
                                </p>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Title') }}</p>
                            <p class="mt-1 text-lg font-semibold text-zinc-900 dark:text-white">{{ $book->title }}</p>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Author') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->writer }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Publisher') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->publisher }}</p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Publication Year') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->publication_year }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Location') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->location ?? __('Not specified') }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Added') }}</p>
                            <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $book->created_at->format('F d, Y \a\t H:i') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Current Loans -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Current Loans') }}</h2>
                    </div>
                    <div class="p-4">
                        @if($currentLoans->count() > 0)
                            <div class="space-y-3">
                                @foreach($currentLoans as $detail)
                                    <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                        <div class="flex-1">
                                            <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->loan->member->name }}</p>
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                                {{ __('Borrowed on') }} {{ $detail->loan->date_loan->format('M d, Y') }}
                                                @if($detail->loan->return_date)
                                                    • {{ __('Due') }} {{ $detail->loan->return_date->format('M d, Y') }}
                                                @endif
                                            </p>
                                        </div>
                                        <flux:badge :color="$detail->loan->loan_status === 'approved' ? 'green' : ($detail->loan->loan_status === 'pending' ? 'yellow' : 'red')">
                                            {{ ucfirst($detail->loan->loan_status) }}
                                        </flux:badge>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No current loans for this book') }}</p>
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
                                @foreach($loanHistory as $detail)
                                    <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                        <div class="flex-1">
                                            <p class="font-medium text-zinc-900 dark:text-white">{{ $detail->loan->member->name }}</p>
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">
                                                {{ $detail->loan->date_loan->format('M d, Y') }} - 
                                                {{ $detail->loan->return_date ? $detail->loan->return_date->format('M d, Y') : __('Not returned') }}
                                            </p>
                                        </div>
                                        <flux:badge :color="$detail->loan->loan_status === 'returned' ? 'green' : 'red'">
                                            {{ ucfirst($detail->loan->loan_status) }}
                                        </flux:badge>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No loan history for this book') }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Availability Status -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Availability') }}</h3>
                    <div class="mt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $book->stock }}</span>
                            <flux:badge :color="$book->stock > 5 ? 'green' : ($book->stock > 0 ? 'yellow' : 'red')" size="lg">
                                @if($book->stock > 5)
                                    {{ __('Available') }}
                                @elseif($book->stock > 0)
                                    {{ __('Low Stock') }}
                                @else
                                    {{ __('Out of Stock') }}
                                @endif
                            </flux:badge>
                        </div>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('copies available') }}</p>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Statistics') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Currently Borrowed') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $currentLoans->count() }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Total Loans') }}</span>
                            <span class="font-semibold text-zinc-900 dark:text-white">{{ $book->loaningDetails->count() }}</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Quick Actions') }}</h3>
                    <div class="space-y-2">
                        <flux:button :href="route('admin.books.edit', $book)" wire:navigate class="w-full" variant="primary" icon="pencil">
                            {{ __('Edit Book') }}
                        </flux:button>
                        <flux:button :href="route('admin.loans.create')" wire:navigate class="w-full" variant="ghost" icon="clipboard-document-list">
                            {{ __('Create Loan') }}
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
