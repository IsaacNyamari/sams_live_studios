<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="lg:ps-6 lg:pe-8 lg:pt-6">
        <x-app.topbar />
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
