<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Book;
use App\Models\Category;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $categoryFilter = '';
    public $sortBy = 'title';
    public $sortDirection = 'asc';

    public function mount()
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter()
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $query = Book::with('category')
            ->where('stock', '>', 0)
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('writer', 'like', '%' . $this->search . '%')
                      ->orWhere('isbn', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->categoryFilter, function ($query) {
                $query->where('id_category', $this->categoryFilter);
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'books' => $query->paginate(12),
            'categories' => Category::withCount('books')->get(),
            'totalBooks' => Book::where('stock', '>', 0)->count(),
        ];
    }
}; ?>

<div title="__('Browse Books')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Browse Books') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Explore our library collection') }}</p>
            </div>
            <flux:button :href="route('student.loans.create')" wire:navigate variant="primary" icon="plus">
                {{ __('Request Loan') }}
            </flux:button>
        </div>

        <!-- Statistics -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3">
                <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                    <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Available Books') }}</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalBooks }}</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="md:col-span-2">
                    <flux:input wire:model.live="search" placeholder="Search by title, author, or ISBN..." icon="magnifying-glass" />
                </div>
                <div>
                    <flux:select wire:model.live="categoryFilter">
                        <option value="">{{ __('All Categories') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->books_count }})</option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
        </div>

        <!-- Books Grid -->
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse($books as $book)
                <div class="rounded-xl border border-zinc-200 bg-white p-4 transition hover:shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex h-full flex-col">
                        <div class="flex-1">
                            <div class="mb-2 flex items-start justify-between">
                                <flux:badge color="zinc" size="sm">{{ $book->category->name }}</flux:badge>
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
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('No books found.') }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-500">{{ __('Try adjusting your search or filters.') }}</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($books->hasPages())
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                {{ $books->links() }}
            </div>
        @endif

        <!-- Browse by Category -->
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Browse by Category') }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($categories as $category)
                    <flux:button 
                        wire:click="$set('categoryFilter', '{{ $category->id }}')" 
                        size="sm" 
                        variant="ghost"
                        class="{{ $categoryFilter == $category->id ? 'bg-blue-100 dark:bg-blue-900/20' : '' }}"
                    >
                        {{ $category->name }} ({{ $category->books_count }})
                    </flux:button>
                @endforeach
                @if($categoryFilter)
                    <flux:button wire:click="$set('categoryFilter', '')" size="sm" variant="ghost" icon="x-mark">
                        {{ __('Clear') }}
                    </flux:button>
                @endif
            </div>
        </div>
    </div>
</div>
