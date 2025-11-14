<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <a href="{{ route('dashboard') }}" class="me-5 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
                <x-app-logo />
            </a>

            <flux:navlist variant="outline">
                @if(auth()->user()->hasRole('Admin'))
                    {{-- Admin Navigation --}}
                    <flux:navlist.group :heading="__('Dashboard')" class="grid">
                        <flux:navlist.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Management')" expandable>
                        <flux:navlist.item icon="book-open" :href="route('admin.books.index')" :current="request()->routeIs('admin.books.*')" wire:navigate>
                            {{ __('Books') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="folder" :href="route('admin.categories.index')" :current="request()->routeIs('admin.categories.*')" wire:navigate>
                            {{ __('Categories') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="users" :href="route('admin.members.index')" :current="request()->routeIs('admin.members.*')" wire:navigate>
                            {{ __('Members') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('admin.loans.index')" :current="request()->routeIs('admin.loans.*')" wire:navigate>
                            {{ __('Loans') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="arrow-uturn-left" :href="route('admin.returns.index')" :current="request()->routeIs('admin.returns.*')" wire:navigate>
                            {{ __('Returns') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="user-group" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')" wire:navigate>
                            {{ __('Users & Roles') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Reports')" class="grid">
                        <flux:navlist.item icon="chart-bar" :href="route('admin.reports.loaning')" :current="request()->routeIs('admin.reports.*')" wire:navigate>
                            {{ __('Loaning Reports') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                @elseif(auth()->user()->hasRole('Staff'))
                    {{-- Staff Navigation --}}
                    <flux:navlist.group :heading="__('Dashboard')" class="grid">
                        <flux:navlist.item icon="home" :href="route('staff.dashboard')" :current="request()->routeIs('staff.dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Management')" expandable>
                        <flux:navlist.item icon="book-open" :href="route('staff.books.index')" :current="request()->routeIs('staff.books.*')" wire:navigate>
                            {{ __('Books') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="folder" :href="route('staff.categories.index')" :current="request()->routeIs('staff.categories.*')" wire:navigate>
                            {{ __('Categories') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="users" :href="route('staff.members.index')" :current="request()->routeIs('staff.members.*')" wire:navigate>
                            {{ __('Members') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('staff.loans.index')" :current="request()->routeIs('staff.loans.*')" wire:navigate>
                            {{ __('Loans') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="arrow-uturn-left" :href="route('staff.returns.index')" :current="request()->routeIs('staff.returns.*')" wire:navigate>
                            {{ __('Returns') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Reports')" class="grid">
                        <flux:navlist.item icon="chart-bar" :href="route('staff.reports.loaning')" :current="request()->routeIs('staff.reports.*')" wire:navigate>
                            {{ __('Loaning Reports') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                @elseif(auth()->user()->hasRole('Student'))
                    {{-- Student Navigation --}}
                    <flux:navlist.group :heading="__('Dashboard')" class="grid">
                        <flux:navlist.item icon="home" :href="route('student.dashboard')" :current="request()->routeIs('student.dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Information')" expandable>
                        <flux:navlist.item icon="book-open" :href="route('student.books.index')" :current="request()->routeIs('student.books.*')" wire:navigate>
                            {{ __('Books') }}
                        </flux:navlist.item>
                        <flux:navlist.item icon="folder" :href="route('student.categories.index')" :current="request()->routeIs('student.categories.*')" wire:navigate>
                            {{ __('Categories') }}
                        </flux:navlist.item>
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('My Loans')" class="grid">
                        <flux:navlist.item icon="clipboard-document-list" :href="route('student.loans.index')" :current="request()->routeIs('student.loans.*')" wire:navigate>
                            {{ __('Loan Requests') }}
                        </flux:navlist.item>
                    </flux:navlist.group>
                @endif
            </flux:navlist>

            <flux:spacer />

            <!-- Desktop User Menu -->
            <flux:dropdown class="hidden lg:block" position="bottom" align="start">
                <flux:profile
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                    icon:trailing="chevrons-up-down"
                    data-test="sidebar-menu-button"
                />

                <flux:menu class="w-[220px]">
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="user" wire:navigate>{{ __('Profile') }}</flux:menu.item>
                        
                        @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Staff'))
                            <flux:menu.item :href="route(auth()->user()->hasRole('Admin') ? 'admin.notifications.index' : 'staff.notifications.index')" icon="bell" wire:navigate>
                                {{ __('Notifications') }}
                                @if(isset($notificationCount) && $notificationCount > 0)
                                    <flux:badge size="sm" color="red" class="ml-2">{{ $notificationCount }}</flux:badge>
                                @endif
                            </flux:menu.item>
                        @elseif(auth()->user()->hasRole('Student'))
                            <flux:menu.item :href="route('student.notifications.index')" icon="bell" wire:navigate>
                                {{ __('Notifications') }}
                                @if(isset($notificationCount) && $notificationCount > 0)
                                    <flux:badge size="sm" color="red" class="ml-2">{{ $notificationCount }}</flux:badge>
                                @endif
                            </flux:menu.item>
                        @endif
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                    <span
                                        class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                    >
                                        {{ auth()->user()->initials() }}
                                    </span>
                                </span>

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                    <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="user" wire:navigate>{{ __('Profile') }}</flux:menu.item>
                        
                        @if(auth()->user()->hasRole('Admin') || auth()->user()->hasRole('Staff'))
                            <flux:menu.item :href="route(auth()->user()->hasRole('Admin') ? 'admin.notifications.index' : 'staff.notifications.index')" icon="bell" wire:navigate>
                                {{ __('Notifications') }}
                                @if(isset($notificationCount) && $notificationCount > 0)
                                    <flux:badge size="sm" color="red" class="ml-2">{{ $notificationCount }}</flux:badge>
                                @endif
                            </flux:menu.item>
                        @elseif(auth()->user()->hasRole('Student'))
                            <flux:menu.item :href="route('student.notifications.index')" icon="bell" wire:navigate>
                                {{ __('Notifications') }}
                                @if(isset($notificationCount) && $notificationCount > 0)
                                    <flux:badge size="sm" color="red" class="ml-2">{{ $notificationCount }}</flux:badge>
                                @endif
                            </flux:menu.item>
                        @endif
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full" data-test="logout-button">
                            {{ __('Log Out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
