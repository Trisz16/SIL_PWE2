<?php

use Livewire\Volt\Component;
use App\Models\Category;

new class extends Component {
    // 1. **FIX: Define the layout here for Full Page Components**
    // This tells Livewire to wrap the component's output in the specified layout.
    public static $layout = 'layouts.app';

    public Category $category;
    public $name = '';

    public function mount(Category $category)
    {
        if (!auth()->user()->hasRole('Staff')) {
            abort(403, 'Unauthorized');
        }

        $this->category = $category;
        $this->name = $category->name;
    }

    public function rules()
    {
        return [
            // Ensure $this->category->id is used for ignoring the current record
            'name' => 'required|string|max:255|unique:categories,name,' . $this->category->id,
        ];
    }

    public function update()
    {
        $validated = $this->validate();

        $this->category->update($validated);

        session()->flash('success', 'Category updated successfully!');

        return redirect()->route('staff.categories.show', $this->category);
    }
}; ?>

<!-- 2. **FIX: This is now the single root element for the component** -->
<div class="flex h-full w-full flex-1 flex-col gap-6" @title="__('Edit Category')">
    <!-- The @title is passed to the layout using the Livewire layout feature -->

    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Edit Category') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Update category information') }}</p>
        </div>
        <flux:button :href="route('staff.categories.show', $category)" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Back to Category') }}
        </flux:button>
    </div>

    <!-- Form -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="update" class="space-y-6">
            <!-- Category Name -->
            <div>
                <flux:label for="name">{{ __('Category Name') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="name" id="name" placeholder="e.g., Fiction, Science, History..." />
                @error('name')
                    <!-- FIX: Removed the HTML comment to simplify Blade parsing. -->
                    <flux:error>{{ $message }}</flux:error>
                @enderror
                <flux:description>{{ __('Enter a unique name for this category') }}</flux:description>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button :href="route('staff.categories.show', $category)" wire:navigate variant="ghost">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Update Category') }}
                </flux:button>
            </div>
        </form>
    </div>

    <!-- Category Info -->
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex items-center gap-3">
            <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
            <div class="flex-1">
                <!-- Using $category->books()->count() multiple times queries the DB multiple times.
                     A simple optimization is to assign the count to a variable or use the relationship once. -->
                @php($bookCount = $category->books()->count())
                <p class="text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('This category contains') }} <strong>{{ $bookCount }}</strong> {{ $bookCount === 1 ? __('book') : __('books') }}
                </p>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('Last updated') }}: {{ $category->updated_at->format('F d, Y \a\t H:i') }}
                </p>
            </div>
        </div>
    </div>
</div>