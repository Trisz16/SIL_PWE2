<?php

use Livewire\Volt\Component;
use Livewire\WithPagination;
use App\Models\Category;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $sortBy = 'name';
    public $sortDirection = 'asc';

    public function mount()
    {
        if (!auth()->user()->hasRole('Staff')) {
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

    public function deleteCategory($id)
    {
        $category = Category::findOrFail($id);
        
        // Check if category has books
        if ($category->books()->count() > 0) {
            session()->flash('error', 'Cannot delete category with existing books. Please reassign or delete the books first.');
            return;
        }
        
        $category->delete();
        
        session()->flash('success', 'Category deleted successfully!');
    }

    /**
     * Define the layout for this Livewire Page Component.
     */
    public function layout()
    {
        return 'layouts.app';
    }

    /**
     * Define the title for this Livewire Page Component.
     */
    public function title()
    {
        return __('Categories Management');
    }

    public function with(): array
    {
        $query = Category::withCount('books')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orderBy($this->sortBy, $this->sortDirection);

        return [
            'categories' => $query->paginate(15),
            'totalCategories' => Category::count(),
            'totalBooks' => \App\Models\Book::count(),
        ];
    }
}; ?>

<!-- The entire template now starts with a single root <div> element. -->
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Categories Management') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Manage book categories') }}</p>
        </div>
        <flux:button :href="route('staff.categories.create')" wire:navigate icon="plus" variant="primary">
            {{ __('Add New Category') }}
        </flux:button>
    </div>

    <!-- Statistics Cards -->
    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Categories') }}</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalCategories }}</p>
                </div>
                <div class="rounded-lg bg-purple-100 p-3 dark:bg-purple-900/20">
                    <flux:icon.folder class="size-6 text-purple-600 dark:text-purple-400" />
                </div>
            </div>
        </div>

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
    </div>

    <!-- Search -->
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:input wire:model.live="search" placeholder="Search categories..." icon="magnifying-glass" />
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

    <!-- Categories Grid -->
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse($categories as $category)
            <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $category->name }}</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                            {{ $category->books_count }} {{ $category->books_count === 1 ? __('book') : __('books') }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-purple-100 p-2 dark:bg-purple-900/20">
                        <flux:icon.folder class="size-5 text-purple-600 dark:text-purple-400" />
                    </div>
                </div>
                
                <div class="mt-4 flex items-center gap-2">
                    <flux:button :href="route('staff.categories.show', $category)" wire:navigate size="sm" variant="ghost" icon="eye" class="flex-1">
                        {{ __('View') }}
                    </flux:button>
                    <flux:button :href="route('staff.categories.edit', $category)" wire:navigate size="sm" variant="ghost" icon="pencil">
                        {{ __('Edit') }}
                    </flux:button>
                    <flux:button wire:click="deleteCategory({{ $category->id }})" wire:confirm="Are you sure you want to delete this category?" size="sm" variant="ghost" icon="trash" class="text-red-600 hover:text-red-700">
                        {{ __('Delete') }}
                    </flux:button>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <flux:icon.folder class="mx-auto size-12 text-zinc-400" />
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('No categories found.') }}</p>
                <flux:button :href="route('staff.categories.create')" wire:navigate class="mt-4" variant="primary" icon="plus">
                    {{ __('Add First Category') }}
                </flux:button>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($categories->hasPages())
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            {{ $categories->links() }}
        </div>
    @endif
</div>