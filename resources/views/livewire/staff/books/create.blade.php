<?php

use Livewire\Volt\Component;
use App\Models\Book;
use App\Models\Category;

new class extends Component {
    public $isbn = '';
    public $title = '';
    public $writer = '';
    public $publisher = '';
    public $publication_year = '';
    public $id_category = '';
    public $stock = 0;
    public $location = '';

    public function mount()
    {
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }
        
        $this->publication_year = date('Y');
    }

    // Volt method to specify the Blade layout file
    public function layout()
    {
        return 'layouts.app';
    }

    // Volt method to specify the page title for the layout
    public function title()
    {
        return __('Add New Book');
    }

    public function rules()
    {
        return [
            'isbn' => 'required|string|unique:books,isbn|max:255',
            'title' => 'required|string|max:255',
            'writer' => 'required|string|max:255',
            'publisher' => 'required|string|max:255',
            'publication_year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'id_category' => 'required|exists:categories,id',
            'stock' => 'required|integer|min:0',
            'location' => 'nullable|string|max:255',
        ];
    }

    public function save()
    {
        $validated = $this->validate();

        Book::create($validated);

        session()->flash('success', 'Book created successfully!');
        
        return redirect()->route('staff.books.index');
    }

    public function with(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
        ];
    }
}; ?>

{{-- The Blade view now has a single root <div> and the layout wrapper has been removed. --}}
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Add New Book') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Add a new book to the library inventory') }}</p>
        </div>
        <flux:button :href="route('staff.books.index')" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Back to Books') }}
        </flux:button>
    </div>

    <!-- Form -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="save" class="space-y-6">
            <!-- ISBN -->
            <div>
                <flux:label for="isbn">{{ __('ISBN') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="isbn" id="isbn" placeholder="978-3-16-148410-0" />
                @error('isbn')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
                <flux:description>{{ __('International Standard Book Number (unique identifier)') }}</flux:description>
            </div>

            <!-- Title -->
            <div>
                <flux:label for="title">{{ __('Book Title') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="title" id="title" placeholder="Enter book title" />
                @error('title')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Author -->
            <div>
                <flux:label for="writer">{{ __('Author') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="writer" id="writer" placeholder="Enter author name" />
                @error('writer')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Publisher and Year -->
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <flux:label for="publisher">{{ __('Publisher') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="publisher" id="publisher" placeholder="Enter publisher name" />
                    @error('publisher')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                </div>

                <div>
                    <flux:label for="publication_year">{{ __('Publication Year') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="publication_year" id="publication_year" type="number" min="1900" :max="date('Y') + 1" />
                    @error('publication_year')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                </div>
            </div>

            <!-- Category -->
            <div>
                <flux:label for="id_category">{{ __('Category') }} <span class="text-red-500">*</span></flux:label>
                <flux:select wire:model="id_category" id="id_category">
                    <option value="">{{ __('Select a category') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </flux:select>
                @error('id_category')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Stock and Location -->
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <flux:label for="stock">{{ __('Stock Quantity') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="stock" id="stock" type="number" min="0" />
                    @error('stock')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                    <flux:description>{{ __('Number of copies available') }}</flux:description>
                </div>

                <div>
                    <flux:label for="location">{{ __('Location') }}</flux:label>
                    <flux:input wire:model="location" id="location" placeholder="e.g., Shelf A-1" />
                    @error('location')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                    <flux:description>{{ __('Physical location in library (optional)') }}</flux:description>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button :href="route('staff.books.index')" wire:navigate variant="ghost">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Create Book') }}
                </flux:button>
            </div>
        </form>
    </div>

    <!-- Help Text -->
    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
        <div class="flex gap-3">
            <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
            <div class="flex-1">
                <p class="text-sm font-medium text-blue-900 dark:text-blue-300">{{ __('Tips for adding books') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-800 dark:text-blue-400">
                    <li>{{ __('ISBN must be unique for each book') }}</li>
                    <li>{{ __('Make sure to select the correct category') }}</li>
                    <li>{{ __('Stock quantity can be updated later') }}</li>
                    <li>{{ __('Location helps staff find books quickly') }}</li>
                </ul>
            </div>
        </div>
    </div>
</div>