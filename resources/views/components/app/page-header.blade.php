@props(['icon' => null, 'eyebrow' => null, 'title', 'description' => null])

<header {{ $attributes->class('mb-8 flex flex-wrap items-center gap-x-5 gap-y-4') }}>
    @if ($icon)
        <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-brand-600/25">
            <flux:icon :icon="$icon" variant="outline" class="size-7" />
        </span>
    @endif
    <div class="min-w-0 flex-1">
        @if ($eyebrow)
            <p class="font-display text-xs font-semibold tracking-[0.2em] text-brand-600 uppercase dark:text-brand-400">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-night-950 dark:text-white">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 text-night-600 dark:text-night-300">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</header>
