<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Category;

new class extends Component {
    use WithPagination;

    public Category $category;
    public $search = '';

    public function mount(Category $category)
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }

        $this->category = $category;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $books = $this->category->books()
            ->where('stock', '>', 0)
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('writer', 'like', '%' . $this->search . '%');
                });
            })
            ->paginate(12);

        return [
            'books' => $books,
            'totalBooks' => $this->category->books()->where('stock', '>', 0)->count(),
        ];
    }
}; ?>

<div title="$category->name">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ $category->name }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Browse books in this category') }}</p>
            </div>
            <flux:button :href="route('student.categories.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back to Categories') }}
            </flux:button>
        </div>

        <!-- Statistics -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3">
                <div class="rounded-lg bg-purple-100 p-3 dark:bg-purple-900/20">
                    <flux:icon.book-open class="size-6 text-purple-600 dark:text-purple-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Available Books in') }} {{ $category->name }}</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalBooks }}</p>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:input wire:model.live="search" placeholder="Search books in this category..." icon="magnifying-glass" />
        </div>

        <!-- Books Grid -->
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($books as $book)
                <div class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex h-full flex-col">
                        <div class="flex-1">
                            <div class="mb-2 flex items-start justify-between">
                                <flux:badge color="purple" size="sm">{{ $category->name }}</flux:badge>
                                <flux:badge :color="$book->stock > 5 ? 'green' : 'yellow'" size="sm">
                                    {{ $book->stock }} {{ __('left') }}
                                </flux:badge>
                            </div>
                            
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-white line-clamp-2">{{ $book->title }}</h3>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ $book->writer }}</p>
                            <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-500">
                                {{ $book->publisher }} • {{ $book->publication_year }}
                            </p>
                            
                            @if($book->location)
                                <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-500">
                                    <flux:icon.map-pin class="inline size-3" /> {{ $book->location }}
                                </p>
                            @endif
                        </div>
                        
                        <div class="mt-4 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                            <flux:button :href="route('student.books.show', $book)" wire:navigate class="w-full" size="sm" variant="ghost" icon="eye">
                                {{ __('View Details') }}
                            </flux:button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:icon.book-open class="mx-auto size-12 text-zinc-400" />
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('No books found in this category.') }}</p>
                    @if($search)
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-500">{{ __('Try adjusting your search.') }}</p>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($books->hasPages())
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                {{ $books->links() }}
            </div>
        @endif

        <!-- Quick Actions -->
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Quick Actions') }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                <flux:button :href="route('student.books.index')" wire:navigate variant="ghost" icon="book-open">
                    {{ __('Browse All Books') }}
                </flux:button>
                <flux:button :href="route('student.categories.index')" wire:navigate variant="ghost" icon="folder">
                    {{ __('All Categories') }}
                </flux:button>
                <flux:button :href="route('student.loans.create')" wire:navigate variant="primary" icon="clipboard-document-list">
                    {{ __('Request Loan') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
