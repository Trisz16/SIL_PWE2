<?php

use Livewire\Volt\Component;
use App\Models\Book;

new class extends Component {
    public Book $book;

    public function mount(Book $book)
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }

        $this->book = $book->load('category');
    }
}; ?>

<div title="$book->title">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ $book->title }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Book Details') }}</p>
            </div>
            <div class="flex items-center gap-2">
                @if($book->stock > 0)
                    <flux:button :href="route('student.loans.create')" wire:navigate variant="primary" icon="clipboard-document-list">
                        {{ __('Request Loan') }}
                    </flux:button>
                @endif
                <flux:button :href="route('student.books.index')" wire:navigate variant="ghost" icon="arrow-left">
                    {{ __('Back to Books') }}
                </flux:button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Book Information -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Main Details -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Book Information') }}</h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Title') }}</p>
                            <p class="mt-1 text-xl font-semibold text-zinc-900 dark:text-white">{{ $book->title }}</p>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Author') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->writer }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Category') }}</p>
                                <p class="mt-1">
                                    <flux:badge color="zinc">{{ $book->category->name }}</flux:badge>
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Publisher') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->publisher }}</p>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Publication Year') }}</p>
                                <p class="mt-1 text-zinc-900 dark:text-white">{{ $book->publication_year }}</p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('ISBN') }}</p>
                                <p class="mt-1 font-mono text-zinc-900 dark:text-white">{{ $book->isbn }}</p>
                            </div>
                            @if($book->location)
                                <div>
                                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Location') }}</p>
                                    <p class="mt-1 text-zinc-900 dark:text-white">
                                        <flux:icon.map-pin class="inline size-4" /> {{ $book->location }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- More Books in Category -->
                <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('More in') }} {{ $book->category->name }}</h2>
                    </div>
                    <div class="p-4">
                        @php
                            $relatedBooks = \App\Models\Book::where('id_category', $book->id_category)
                                ->where('id', '!=', $book->id)
                                ->where('stock', '>', 0)
                                ->take(3)
                                ->get();
                        @endphp

                        @if($relatedBooks->count() > 0)
                            <div class="space-y-3">
                                @foreach($relatedBooks as $relatedBook)
                                    <div class="flex items-center justify-between rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                                        <div class="flex-1">
                                            <p class="font-medium text-zinc-900 dark:text-white">{{ $relatedBook->title }}</p>
                                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $relatedBook->writer }}</p>
                                        </div>
                                        <flux:button :href="route('student.books.show', $relatedBook)" wire:navigate size="sm" variant="ghost" icon="eye">
                                            {{ __('View') }}
                                        </flux:button>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-4">
                                <flux:button :href="route('student.categories.show', $book->category)" wire:navigate class="w-full" size="sm" variant="ghost">
                                    {{ __('View All in Category') }} →
                                </flux:button>
                            </div>
                        @else
                            <p class="text-center text-sm text-zinc-600 dark:text-zinc-400">{{ __('No other books in this category') }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Availability -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Availability') }}</h3>
                    <div class="mt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-3xl font-bold text-zinc-900 dark:text-white">{{ $book->stock }}</span>
                            <flux:badge :color="$book->stock > 5 ? 'green' : ($book->stock > 0 ? 'yellow' : 'red')" size="lg">
                                @if($book->stock > 5)
                                    {{ __('Available') }}
                                @elseif($book->stock > 0)
                                    {{ __('Limited') }}
                                @else
                                    {{ __('Out of Stock') }}
                                @endif
                            </flux:badge>
                        </div>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('copies available') }}</p>
                    </div>

                    @if($book->stock > 0)
                        <div class="mt-4">
                            <flux:button :href="route('student.loans.create')" wire:navigate class="w-full" variant="primary" icon="clipboard-document-list">
                                {{ __('Request Loan') }}
                            </flux:button>
                        </div>
                    @else
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-900/50 dark:bg-red-900/10">
                            <p class="text-sm text-red-800 dark:text-red-400">{{ __('This book is currently unavailable') }}</p>
                        </div>
                    @endif
                </div>

                <!-- Quick Info -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Quick Info') }}</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex items-center gap-3">
                            <flux:icon.book-open class="size-5 text-zinc-400" />
                            <div class="flex-1">
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Category') }}</p>
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $book->category->name }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <flux:icon.user class="size-5 text-zinc-400" />
                            <div class="flex-1">
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Author') }}</p>
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $book->writer }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <flux:icon.calendar class="size-5 text-zinc-400" />
                            <div class="flex-1">
                                <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Published') }}</p>
                                <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $book->publication_year }}</p>
                            </div>
                        </div>
                        @if($book->location)
                            <div class="flex items-center gap-3">
                                <flux:icon.map-pin class="size-5 text-zinc-400" />
                                <div class="flex-1">
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __('Location') }}</p>
                                    <p class="text-sm font-medium text-zinc-900 dark:text-white">{{ $book->location }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Browse More -->
                <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                    <h3 class="mb-4 text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Browse More') }}</h3>
                    <div class="space-y-2">
                        <flux:button :href="route('student.books.index')" wire:navigate class="w-full" variant="ghost" icon="book-open">
                            {{ __('All Books') }}
                        </flux:button>
                        <flux:button :href="route('student.categories.show', $book->category)" wire:navigate class="w-full" variant="ghost" icon="folder">
                            {{ __('Same Category') }}
                        </flux:button>
                        <flux:button :href="route('student.categories.index')" wire:navigate class="w-full" variant="ghost" icon="squares-2x2">
                            {{ __('All Categories') }}
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
