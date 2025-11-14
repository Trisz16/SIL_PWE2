<?php

use Livewire\Volt\Component;
use App\Models\Book;
use App\Models\Category;

new class extends Component {
    public Book $book;
    public $isbn = '';
    public $title = '';
    public $writer = '';
    public $publisher = '';
    public $publication_year = '';
    public $id_category = '';
    public $stock = 0;
    public $location = '';

    public function mount(Book $book)
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }

        $this->book = $book;
        $this->isbn = $book->isbn;
        $this->title = $book->title;
        $this->writer = $book->writer;
        $this->publisher = $book->publisher;
        $this->publication_year = $book->publication_year;
        $this->id_category = $book->id_category;
        $this->stock = $book->stock;
        $this->location = $book->location;
    }

    public function rules()
    {
        return [
            'isbn' => 'required|string|max:255|unique:books,isbn,' . $this->book->id,
            'title' => 'required|string|max:255',
            'writer' => 'required|string|max:255',
            'publisher' => 'required|string|max:255',
            'publication_year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'id_category' => 'required|exists:categories,id',
            'stock' => 'required|integer|min:0',
            'location' => 'nullable|string|max:255',
        ];
    }

    public function update()
    {
        $validated = $this->validate();

        $this->book->update($validated);

        session()->flash('success', 'Book updated successfully!');
        
        return redirect()->route('admin.books.show', $this->book);
    }

    public function with(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
        ];
    }
}; ?>

<div title="__('Edit Book')">
    <div class="flex h-full w-full flex-1 flex-col gap-6">
        <!-- Page Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Edit Book') }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Update book information') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <flux:button :href="route('admin.books.show', $book)" wire:navigate variant="ghost" icon="arrow-left">
                    {{ __('Back to Book') }}
                </flux:button>
            </div>
        </div>

        <!-- Form -->
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            <form wire:submit="update" class="space-y-6">
                <!-- ISBN -->
                <div>
                    <flux:label for="isbn">{{ __('ISBN') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="isbn" id="isbn" placeholder="978-3-16-148410-0" />
                    @error('isbn')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror>
                    <flux:description>{{ __('International Standard Book Number (unique identifier)') }}</flux:description>
                </div>

                <!-- Title -->
                <div>
                    <flux:label for="title">{{ __('Book Title') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="title" id="title" placeholder="Enter book title" />
                    @error('title')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror>
                </div>

                <!-- Author -->
                <div>
                    <flux:label for="writer">{{ __('Author') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="writer" id="writer" placeholder="Enter author name" />
                    @error('writer')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror>
                </div>

                <!-- Publisher and Year -->
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <flux:label for="publisher">{{ __('Publisher') }} <span class="text-red-500">*</span></flux:label>
                        <flux:input wire:model="publisher" id="publisher" placeholder="Enter publisher name" />
                        @error('publisher')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror>
                    </div>

                    <div>
                        <flux:label for="publication_year">{{ __('Publication Year') }} <span class="text-red-500">*</span></flux:label>
                        <flux:input wire:model="publication_year" id="publication_year" type="number" min="1900" :max="date('Y') + 1" />
                        @error('publication_year')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror>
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
                    @enderror>
                </div>

                <!-- Stock and Location -->
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <flux:label for="stock">{{ __('Stock Quantity') }} <span class="text-red-500">*</span></flux:label>
                        <flux:input wire:model="stock" id="stock" type="number" min="0" />
                        @error('stock')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror>
                        <flux:description>{{ __('Number of copies available') }}</flux:description>
                    </div>

                    <div>
                        <flux:label for="location">{{ __('Location') }}</flux:label>
                        <flux:input wire:model="location" id="location" placeholder="e.g., Shelf A-1" />
                        @error('location')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror>
                        <flux:description>{{ __('Physical location in library (optional)') }}</flux:description>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                    <flux:button :href="route('admin.books.show', $book)" wire:navigate variant="ghost">
                        {{ __('Cancel') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary" icon="check">
                        {{ __('Update Book') }}
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Book Info -->
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3">
                <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
                <div class="flex-1">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">
                        {{ __('Last updated') }}: {{ $book->updated_at->format('F d, Y \a\t H:i') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
