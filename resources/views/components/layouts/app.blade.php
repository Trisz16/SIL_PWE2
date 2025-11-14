<x-layouts.app.sidebar-dynamic :title="$title ?? null">
    <flux:main>
        {{ $slot }}
    </flux:main>
</x-layouts.app.sidebar-dynamic>
