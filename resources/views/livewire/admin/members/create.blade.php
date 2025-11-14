<?php

use Livewire\Volt\Component;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

new class extends Component {
    public $nim = '';
    public $name = '';
    public $major = '';
    public $no_hp = '';
    public $email = '';
    public $address = '';
    
    // User account fields
    public $create_account = true;
    public $username = '';
    public $password = '';
    public $password_confirmation = '';

    // Define the layout for this Full Page Component
    public static function layout($attributes = [])
    {
        return view('layouts.app', ['title' => __('Add New Member')]);
    }

    public function mount()
    {
        if (!auth()->user()->hasRole('Admin')) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatedEmail()
    {
        // Auto-generate username from email if not set
        if (empty($this->username) && !empty($this->email)) {
            $this->username = explode('@', $this->email)[0];
        }
    }

    public function rules()
    {
        $rules = [
            'nim' => 'required|string|max:255|unique:members,nim',
            'name' => 'required|string|max:255',
            'major' => 'required|string|max:255',
            'no_hp' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:members,email',
            'address' => 'required|string',
        ];

        if ($this->create_account) {
            $rules['username'] = 'required|string|max:255|unique:users,username';
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        return $rules;
    }

    public function save()
    {
        $validated = $this->validate();

        // Create member
        $member = Member::create([
            'nim' => $validated['nim'],
            'name' => $validated['name'],
            'major' => $validated['major'],
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'],
            'address' => $validated['address'],
        ]);

        // Create user account if requested
        if ($this->create_account) {
            $user = User::create([
                'username' => $validated['username'],
                'full_name' => $validated['name'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'nim' => $validated['nim'],
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            // Assign Student role
            $user->assignRole('Student');
        }

        session()->flash('success', 'Member created successfully!' . ($this->create_account ? ' User account has been created.' : ''));
        
        return redirect()->route('admin.members.index');
    }
}; ?>
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <!-- Page Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">{{ __('Add New Member') }}</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Register a new library member') }}</p>
        </div>
        <flux:button :href="route('admin.members.index')" wire:navigate variant="ghost" icon="arrow-left">
            {{ __('Back to Members') }}
        </flux:button>
    </div>

    <!-- Form -->
    <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <form wire:submit="save" class="space-y-6">
            <!-- Member Information Section -->
            <div>
                <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ __('Member Information') }}</h3>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Basic information about the member') }}</p>
            </div>

            <!-- NIM -->
            <div>
                <flux:label for="nim">{{ __('NIM (Student ID)') }} <span class="text-red-500">*</span></flux:label>
                <flux:input wire:model="nim" id="nim" placeholder="e.g., 2021001" />
                @error('nim')
                    <flux:error>{{ $message }}</flux:error>
                @enderror
                <flux:description>{{ __('Unique student identification number') }}</flux:description>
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
                    <flux:input wire:model.blur="email" id="email" type="email" placeholder="student@example.com" />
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

            <!-- User Account Section -->
            <div class="border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <div class="flex items-center gap-3">
                    <flux:checkbox wire:model.live="create_account" id="create_account" />
                    <flux:label for="create_account">{{ __('Create user account for this member') }}</flux:label>
                </div>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ __('Enable this to create a login account with Student role') }}
                </p>
            </div>

            @if($create_account)
                <div class="space-y-4 rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800">
                    <h4 class="font-medium text-zinc-900 dark:text-white">{{ __('Account Credentials') }}</h4>

                    <!-- Username -->
                    <div>
                        <flux:label for="username">{{ __('Username') }} <span class="text-red-500">*</span></flux:label>
                        <flux:input wire:model="username" id="username" placeholder="Enter username" />
                        @error('username')
                            <flux:error>{{ $message }}</flux:error>
                        @enderror
                        <flux:description>{{ __('Used for login (auto-generated from email)') }}</flux:description>
                    </div>

                    <!-- Password -->
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <flux:label for="password">{{ __('Password') }} <span class="text-red-500">*</span></flux:label>
                            <flux:input wire:model="password" id="password" type="password" placeholder="Enter password" />
                            @error('password')
                                <flux:error>{{ $message }}</flux:error>
                            @enderror
                        </div>

                        <div>
                            <flux:label for="password_confirmation">{{ __('Confirm Password') }} <span class="text-red-500">*</span></flux:label>
                            <flux:input wire:model="password_confirmation" id="password_confirmation" type="password" placeholder="Confirm password" />
                        </div>
                    </div>
                </div>
            @endif

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:button :href="route('admin.members.index')" wire:navigate variant="ghost">
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary" icon="check">
                    {{ __('Create Member') }}
                </flux:button>
            </div>
        </form>
    </div>

    <!-- Help Text -->
    <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 dark:border-blue-900/50 dark:bg-blue-900/10">
        <div class="flex gap-3">
            <flux:icon.information-circle class="size-5 text-blue-600 dark:text-blue-400" />
            <div class="flex-1">
                <p class="text-sm font-medium text-blue-900 dark:text-blue-300">{{ __('Important Notes') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-blue-800 dark:text-blue-400">
                    <li>{{ __('NIM must be unique and will be used as the primary identifier') }}</li>
                    <li>{{ __('Email must be unique across all members') }}</li>
                    <li>{{ __('If you create a user account, the member can login to the system') }}</li>
                    <li>{{ __('User account will automatically be assigned the Student role') }}</li>
                    <li>{{ __('Password must be at least 8 characters long') }}</li>
                </ul>
            </div>
        </div>
    </div>
</div>