<?php

use Livewire\Volt\Component;
use App\Models\Category;

new class extends Component {
    public $search = '';

    public function mount()
    {
        if (!auth()->user()->hasRole('Student')) {
            abort(403, 'Unauthorized');
        }
    }

    public function with(): array
    {
        $query = Category::withCount(['books' => function ($query) {
                $query->where('stock', '>', 0);
            }])
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%');
            })
            ->orderBy('name');

        return [
            'categories' => $query->get(),
            'totalCategories' => Category::count(),
        ];
    }
}; ?>

<div :title="__('Browse Categories')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Browse Categories') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Explore books by category') }}</p>
            </div>
        </div>

        <!-- Statistics -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3">
                <div class="rounded-lg bg-purple-100 p-3 dark:bg-purple-900/20">
                    <flux:icon.folder class="size-6 text-purple-600 dark:text-purple-400" />
                </div>
                <div>
                    <p class="text-sm font-medium text-zinc-600 dark:text-zinc-400">{{ __('Total Categories') }}</p>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $totalCategories }}</p>
                </div>
            </div>
        </div>

        <!-- Search -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:input wire:model.live="search" placeholder="Search categories..." icon="magnifying-glass" />
        </div>

        <!-- Categories Grid -->
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse($categories as $category)
                <a href="{{ route('student.categories.show', $category) }}" wire:navigate 
                   class="group rounded-xl border border-zinc-200 bg-white p-6 transition hover:shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3">
                                <div class="rounded-lg bg-purple-100 p-2 dark:bg-purple-900/20">
                                    <flux:icon.folder class="size-5 text-purple-600 dark:text-purple-400" />
                                </div>
                                <h3 class="text-lg font-semibold text-zinc-900 group-hover:text-blue-600 dark:text-white dark:group-hover:text-blue-400">
                                    {{ $category->name }}
                                </h3>
                            </div>
                            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                                {{ $category->books_count }} {{ $category->books_count === 1 ? __('book available') : __('books available') }}
                            </p>
                        </div>
                        <flux:icon.chevron-right class="size-5 text-zinc-400 transition group-hover:translate-x-1" />
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:icon.folder class="mx-auto size-12 text-zinc-400" />
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('No categories found.') }}</p>
                </div>
            @endforelse
        </div>

        <!-- Quick Links -->
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
            <div class="flex items-center gap-3">
                <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
                <div class="flex-1">
                    <p class="text-sm font-medium text-blue-900 dark:text-blue-300">{{ __('Looking for something specific?') }}</p>
                    <p class="mt-1 text-sm text-blue-800 dark:text-blue-400">
                        {{ __('Browse all books or search by title, author, or ISBN.') }}
                    </p>
                </div>
                <flux:button :href="route('student.books.index')" wire:navigate variant="primary" size="sm">
                    {{ __('Browse All Books') }}
                </flux:button>
            </div>
        </div>
    </div>
</div>
