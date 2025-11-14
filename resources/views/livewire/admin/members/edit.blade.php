<?php

use Livewire\Volt\Component;
use App\Models\Member;

new class extends Component {
    public Member $member;
    public $nim = '';
    public $name = '';
    public $major = '';
    public $no_hp = '';
    public $email = '';
    public $address = '';

    public function mount(Member $member)
    {
        // This check is already covered by the route middleware ('role:Admin'),
        // but keeping it here as it was in your original code's logic.
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }

        $this->member = $member;
        $this->nim = $member->nim;
        $this->name = $member->name;
        $this->major = $member->major;
        $this->no_hp = $member->no_hp;
        $this->email = $member->email;
        $this->address = $member->address;
    }

    public function rules()
    {
        return [
            // The unique rule should ignore the current member's record by its unique ID,
            // but since you are using 'nim' as the primary key for ignoring, I'll keep your original syntax.
            'nim' => 'required|string|max:255|unique:members,nim,' . $this->member->nim . ',nim',
            'name' => 'required|string|max:255',
            'major' => 'required|string|max:255',
            'no_hp' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:members,email,' . $this->member->nim . ',nim',
            'address' => 'required|string',
        ];
    }

    public function update()
    {
        $validated = $this->validate();

        $this->member->update($validated);

        // Update associated user if exists
        if ($this->member->user) {
            $this->member->user->update([
                'full_name' => $validated['name'],
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);
        }

        session()->flash('success', 'Member updated successfully!');
        
        return redirect()->route('admin.members.show', $this->member);
    }
}; ?>
{{--
|--------------------------------------------------------------------------
| FIX: Livewire Component must have a single root HTML element.
| The surrounding <x-layouts.app> tag was removed to ensure the main content
| <div> is the sole root element for the Livewire component.
|--------------------------------------------------------------------------
--}}
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            {{-- Assuming the layout component previously set the title, you might need to ensure this is set elsewhere --}}
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Edit Member') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Update member information') }}</p>
        </div>
        <flux:button :href="route('admin.members.show', $member)" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Back to Member') }}
        </flux:button>
    </div>

    <!-- Form -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="update" class="space-y-6">
            <!-- NIM (Read-only) -->
            <div>
                <flux:label for="nim">{{ __('NIM (Student ID)') }}</flux:label>
                <flux:input wire:model="nim" id="nim" disabled />
                <flux:description>{{ __('NIM cannot be changed') }}</flux:description>
            </div>

            <!-- Name -->
            <div>
                <flux:label for="name">{{ __('Full Name') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="name" id="name" placeholder="Enter full name" />
                @error('name')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Major -->
            <div>
                <flux:label for="major">{{ __('Major/Department') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="major" id="major" placeholder="e.g., Computer Science" />
                @error('major')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Contact Information -->
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <flux:label for="email">{{ __('Email Address') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="email" id="email" type="email" placeholder="student@example.com" />
                    @error('email')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                </div>

                <div>
                    <flux:label for="no_hp">{{ __('Phone Number') }} <span class="text-red-500">*</span></flux:label>
                    <flux:input wire:model="no_hp" id="no_hp" placeholder="081234567890" />
                    @error('no_hp')
                        <flux:error>{{ $message }}</flux:error>
                    @enderror
                </div>
            </div>

            <!-- Address -->
            <div>
                <flux:label for="address">{{ __('Address') }} <span class="text-red-500">*</span></flux:label>
                <flux:textarea wire:model="address" id="address" rows="3" placeholder="Enter full address" />
                @error('address')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button :href="route('admin.members.show', $member)" wire:navigate variant="ghost">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Update Member') }}
                </flux:button>
            </div>
        </form>
    </div>

    <!-- Info -->
    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
        <div class="flex gap-3">
            <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
            <div class="flex-1">
                <p class="text-sm text-blue-800 dark:text-blue-400">
                    @if($member->user)
                        {{ __('This member has an associated user account. Updating the name and email will also update the user account.') }}
                    @else
                        {{ __('This member does not have a user account yet.') }}
                    @endif
                </p>
                <p class="mt-1 text-sm text-blue-800 dark:text-blue-400">
                    {{ __('Last updated') }}: {{ $member->updated_at->format('F d, Y \a\t H:i') }}
                </p>
            </div>
        </div>
    </div>
</div>