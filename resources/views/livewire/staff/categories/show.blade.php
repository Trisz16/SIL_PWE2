<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Category;

new class extends Component {
    use WithPagination;

    // Define the layout used for this full-page component
    public static string $layout = 'layouts.app';

    public Category $category;
    public $search = '';

    public function mount(Category $category)
    {
        // Check for staff role
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }

        $this->category = $category;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function deleteCategory()
    {
        // Optimization: Run books count once
        $bookCount = $this->category->books()->count();

        if ($bookCount > 0) {
            session()->flash('error', 'Cannot delete category with existing books. Please reassign or delete the books first.');
            return;
        }
        
        $this->category->delete();
        
        session()->flash('success', 'Category deleted successfully!');
        
        return redirect()->route('staff.categories.index');
    }

    public function with(): array
    {
        // Store the base query to avoid re-instantiating the relationship on every call
        $baseBooksQuery = $this->category->books();

        $books = $baseBooksQuery->clone()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%' . $this->search . '%')
                      ->orWhere('writer', 'like', '%' . $this->search . '%')
                      ->orWhere('isbn', 'like', '%' . $this->search . '%');
                });
            })
            ->paginate(10);

        // Perform counts efficiently by using the base query clone
        $totalBooks = $baseBooksQuery->clone()->count();
        $availableBooks = $baseBooksQuery->clone()->where('stock', '>', 0)->count();

        return [
            'books' => $books,
            'totalBooks' => $totalBooks,
            'availableBooks' => $availableBooks,
            // Pass the category name as the title for the layout
            'title' => $this->category->name, 
        ];
    }
}; ?>

<!-- 
    The fix is applying the layout explicitly in the PHP class using `public static string $layout = 'layouts.app';`
    The Blade view must still maintain a single root element (the <div> below).
-->
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ $category->name }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Category Details') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <flux:button :href="route('staff.categories.edit', $category)" wire:navigate variant="primary" icon="pencil">
                {{ __('Edit Category') }}
            </flux:button>
            <flux:button wire:click="deleteCategory" wire:confirm="Are you sure you want to delete this category? This action cannot be undone." variant="danger" icon="trash">
                {{ __('Delete') }}
            </flux:button>
            <flux:button :href="route('staff.categories.index')" wire:navigate variant="ghost" icon="arrow-left">
                {{ __('Back') }}
            </flux:button>
        </div>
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

    <!-- Statistics Cards -->
    <div class="grid gap-4 md:grid-cols-3">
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
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Available') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $availableBooks }}</p>
                </div>
                <div class="rounded-lg bg-green-100 p-3 dark:bg-green-900/20">
                    <flux:icon.check-circle class="size-6 text-green-600 dark:text-green-400" />
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Out of Stock') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalBooks - $availableBooks }}</p>
                </div>
                <div class="rounded-lg bg-red-100 p-3 dark:bg-red-900/20">
                    <flux:icon.x-circle class="size-6 text-red-600 dark:text-red-400" />
                </div>
            </div>
        </div>
    </div>

    <!-- Category Info -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Category Information') }}</h2>
        <div class="mt-4 space-y-3">
            <div>
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Category Name') }}</p>
                <p class="mt-1 text-zinc-900 dark:text-white">{{ $category->name }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Created') }}</p>
                <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $category->created_at->format('F d, Y \a\t H:i') }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Last Updated') }}</p>
                <p class="mt-1 text-sm text-zinc-900 dark:text-white">{{ $category->updated_at->format('F d, Y \a\t H:i') }}</p>
            </div>
        </div>
    </div>

    <!-- Books in Category -->
    <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
        <div class="border-b border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Books in this Category') }}</h2>
                <flux:button :href="route('staff.books.create')" wire:navigate size="sm" variant="primary" icon="plus">
                    {{ __('Add Book') }}
                </flux:button>
            </div>
            <div class="mt-4">
                <flux:input wire:model.live="search" placeholder="Search books in this category..." icon="magnifying-glass" />
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('ISBN') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Title') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Author') }}</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold text-zinc-900 dark:text-white">{{ __('Stock') }}</th>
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
                                <flux:badge :color="$book->stock > 5 ? 'green' : ($book->stock > 0 ? 'yellow' : 'red')">
                                    {{ $book->stock }} {{ __('available') }}
                                </flux:badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button :href="route('staff.books.show', $book)" wire:navigate size="sm" variant="ghost" icon="eye">
                                        {{ __('View') }}
                                    </flux:button>
                                    <flux:button :href="route('staff.books.edit', $book)" wire:navigate size="sm" variant="ghost" icon="pencil">
                                        {{ __('Edit') }}
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-zinc-600 dark:text-zinc-400">
                                {{ __('No books found in this category.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($books->hasPages())
            <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-700">
                {{ $books->links() }}
            </div>
        @endif
    </div>
</div>