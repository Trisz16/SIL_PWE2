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

    // *** MODIFICATION 1: Apply the Layout using the layout() method ***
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

    public function updatingCategoryFilter()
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

    public function deleteBook($id)
    {
        $book = Book::findOrFail($id);
        $book->delete();
        
        session()->flash('success', 'Book deleted successfully!');
    }

    public function with(): array
    {
        $query = Book::with('category')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('isbn', 'like', '%' . $this->search . '%')
                      ->orWhere('writer', 'like', '%' . $this->search . '%')
                      ->orWhere('publisher', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->categoryFilter, function ($query) {
                $query->where('id_category', $this->categoryFilter);
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'books' => $query->paginate(10),
            'categories' => Category::all(),
            'totalBooks' => Book::count(),
            'lowStockBooks' => Book::where('stock', '<', 3)->count(),
        ];
    }
} ?>

{{-- *** MODIFICATION 2: Removed <x-layouts.app> and its closing tag *** --}}
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Books Management') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage library book inventory') }}</p>
        </div>
        <flux:button :href="route('admin.books.create')" wire:navigate icon="plus" variant="primary">
            {{ __('Add New Book') }}
        </flux:button>
    </div>

    <!-- Statistics Cards -->
    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Books') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalBooks }}</p>
                </div>
                <div class="rounded-lg bg-blue-100 p-3 dark:bg-blue-900/20">
                    <flux:icon.book-open class="size-6 text-blue-600 dark:text-blue-400" />
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Low Stock Books') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $lowStockBooks }}</p>
                </div>
                <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                    <flux:icon.exclamation-triangle class="size-6 text-red-600 dark:text-red-400" />
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <flux:input wire:model.live="search" placeholder="Search by title, ISBN, author, or publisher..." icon="magnifying-glass" />
            </div>
            <div>
                <flux:select wire:model.live="categoryFilter">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex items-center gap-2">
                <flux:button wire:click="$set('search', '')" variant="ghost" size="sm">
                    {{ __('Clear Filters') }}
                </flux:button>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 dark:border-green-900/50 dark:bg-green-900/10">
            <p class="text-sm text-green-800 dark:text-green-400">{{ session('success') }}</p>
        </div>
    @endif

    <!-- Books Table -->
    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('isbn')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('ISBN') }}
                                @if($sortBy === 'isbn')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('title')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Title') }}
                                @if($sortBy === 'title')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('writer')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Author') }}
                                @if($sortBy === 'writer')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Category') }}</th>
                        <th class="px-4 py-3 text-left">
                            <button wire:click="sortBy('stock')" class="flex items-center gap-1 text-sm font-semibold text-zinc-900 dark:text-white">
                                {{ __('Stock') }}
                                @if($sortBy === 'stock')
                                    <flux:icon.chevron-up-down class="size-4" />
                                @endif
                            </button>
                        </th>
                        <th class="px-4 py-3 text-right text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse($books as $book)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800">
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $book->isbn }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-zinc-900 dark:text-white">{{ $book->title }}</div>
                                <div class="text-sm text-zinc-600 dark:text-zinc-400">{{ $book->publisher }} ({{ $book->publication_year }})</div>
                            </td>
                            <td class="px-4 py-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $book->writer }}</td>
                            <td class="px-4 py-3">
                                <flux:badge color="zinc">{{ $book->category->name }}</flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <flux:badge :color="$book->stock > 5 ? 'green' : ($book->stock > 0 ? 'yellow' : 'red')">
                                    {{ $book->stock }} {{ __('available') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button :href="route('admin.books.show', $book)" wire:navigate size="sm" variant="ghost" icon="eye">
                                        {{ __('View') }}
                                    </flux:button>
                                    <flux:button :href="route('admin.books.edit', $book)" wire:navigate size="sm" variant="ghost" icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:button>
                                    <flux:button wire:click="deleteBook({{ $book->id }})" wire:confirm="Are you sure you want to delete this book?" size="sm" variant="ghost" icon="trash" class="text-red-600 hover:text-red-700">
                                        {{ __('Delete') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                {{ __('No books found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
            {{ $books->links() }}
        </div>
    </div>
</div>