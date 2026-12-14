<div class="flex items-start gap-6 max-md:flex-col">
    <nav class="app-card grid w-full gap-1 p-2.5 sm:p-2.5 md:w-60 md:shrink-0" aria-label="{{ __('Settings') }}">
        @foreach ([
            ['profile.edit', 'user-circle', __('Profile')],
            ['security.edit', 'shield-check', __('Security')],
            ['appearance.edit', 'paint-brush', __('Appearance')],
        ] as [$route, $icon, $label])
            @php($current = request()->routeIs($route))
            <a
                href="{{ route($route) }}"
                wire:navigate
                @if ($current) aria-current="page" @endif
                @class([
                    'flex items-center gap-3 rounded-2xl px-4 py-2.5 text-sm font-medium transition-colors',
                    'bg-gradient-to-r from-brand-500 to-brand-700 text-white shadow-md shadow-brand-600/20' => $current,
                    'text-night-700 hover:bg-night-950/5 dark:text-night-200 dark:hover:bg-white/5' => ! $current,
                ])
            >
                <flux:icon :icon="$icon" variant="outline" class="size-5" />
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="app-card w-full flex-1 self-stretch">
        <flux:heading size="lg">{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div class="mt-5 w-full max-w-xl">
            {{ $slot }}
        </div>
    </div>
</div>
