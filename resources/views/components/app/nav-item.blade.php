@props(['href', 'icon', 'current' => false])

{{-- Sidebar link: icon in a rounded tile; the current page gets the red tile and a raised row. --}}
<a
    href="{{ $href }}"
    wire:navigate
    @if ($current) aria-current="page" @endif
    {{ $attributes->class([
        'group flex items-center gap-3 rounded-2xl p-1.5 pe-3 text-sm font-medium transition-colors',
        'bg-white/[0.07] text-white ring-1 ring-white/10' => $current,
        'text-night-300 hover:bg-white/[0.04] hover:text-white' => ! $current,
    ]) }}
>
    <span @class([
        'flex size-9 shrink-0 items-center justify-center rounded-xl transition-colors',
        'bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-lg shadow-black/30' => $current,
        'bg-white/[0.04] text-night-300 ring-1 ring-white/5 group-hover:text-white' => ! $current,
    ])>
        <flux:icon :icon="$icon" variant="outline" class="size-[1.15rem]" />
    </span>
    <span class="truncate">{{ $slot }}</span>
</a>
