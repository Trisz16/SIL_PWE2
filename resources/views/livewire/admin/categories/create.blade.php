<?php

use Livewire\Volt\Component;
use App\Models\Category;

new class extends Component {
    public $name = '';

    public function mount()
    {
        // This check is already enforced by the route middleware (role:Admin),
        // but keeping it here is a good security measure.
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255|unique:categories,name',
        ];
    }

    public function save()
    {
        $validated = $this->validate();

        Category::create($validated);

        session()->flash('success', 'Category created successfully!');

        return redirect()->route('admin.categories.index');
    }
}; ?>
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Add New Category') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Create a new book category') }}</p>
        </div>
        <flux:button :href="route('admin.categories.index')" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Back to Categories') }}
        </flux:button>
    </div>

    <!-- Form -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="save" class="space-y-6">
            <!-- Category Name -->
            <div>
                <flux:label for="name">{{ __('Category Name') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="name" id="name" placeholder="e.g., Fiction, Science, History..." />
                @error('name')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
                <flux:description>{{ __('Enter a unique name for this category') }}</flux:description>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button :href="route('admin.categories.index')" wire:navigate variant="ghost">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Create Category') }}
                </flux:button>
            </div>
        </form>
    </div>

    <!-- Help Text -->
    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
        <div class="flex gap-3">
            <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
            <div class="flex-1">
                <p class="text-sm font-medium text-blue-900 dark:text-blue-300">{{ __('Category Guidelines') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-800 dark:text-blue-400">
                    <li>{{ __('Use clear, descriptive names') }}</li>
                    <li>{{ __('Category names must be unique') }}</li>
                    <li>{{ __('Consider using broad categories that can contain multiple books') }}</li>
                    <li>{{ __('Examples: Fiction, Non-Fiction, Science, History, Technology, etc.') }}</li>
                </ul>
            </div>
        </div>
    </div>
</div>