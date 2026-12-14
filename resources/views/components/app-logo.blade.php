@props([
    'sidebar' => false,
])

{{-- The studio's logo, drawn exactly as in the public site's header. --}}
<a {{ $attributes->class(['flex items-center gap-3', 'px-1 py-1' => $sidebar]) }}>
    <img src="{{ asset('images/site/logo-mark.png') }}" alt="" width="40" height="41" class="size-9 shrink-0">
    <span class="font-display leading-none text-zinc-900 dark:text-white">
        <span class="block text-[0.85rem] font-semibold tracking-wide whitespace-nowrap uppercase">Sam's <span class="text-brand-500">Live</span> Studios</span>
        <span class="mt-1 block text-[0.55rem] tracking-[0.1em] whitespace-nowrap text-zinc-500 uppercase dark:text-night-300">Bringing every moment to live</span>
    </span>
</a>
