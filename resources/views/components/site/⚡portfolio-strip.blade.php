<?php

use App\Support\Portfolio;
use Livewire\Component;

/**
 * A row of recent portfolio photographs on the home page.
 * Lazy-loaded so the hero renders without waiting for it.
 */
new class extends Component
{
    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'albums' => Portfolio::albums()->take(5),
        ];
    }

    public function placeholder(): string
    {
        return <<<'HTML'
        <div class="mt-5 grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5" aria-hidden="true">
            <div class="aspect-square animate-pulse rounded-sm bg-night-800"></div>
            <div class="aspect-square animate-pulse rounded-sm bg-night-800"></div>
            <div class="aspect-square animate-pulse rounded-sm bg-night-800"></div>
            <div class="hidden aspect-square animate-pulse rounded-sm bg-night-800 lg:block"></div>
            <div class="hidden aspect-square animate-pulse rounded-sm bg-night-800 lg:block"></div>
        </div>
        HTML;
    }
};
?>

<div class="mt-5">
    @if ($albums->isNotEmpty())
    <ul class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($albums as $album)
            <li wire:key="strip-{{ $album['slug'] }}" @class(['hidden lg:block' => $loop->index === 4, 'sm:hidden lg:block' => $loop->index === 3])>
                <a href="{{ route('portfolio', ['album' => $album['slug']]) }}" wire:navigate class="group block">
                    <span class="block aspect-square overflow-hidden rounded-sm bg-night-800">
                        @if ($album['cover'])
                            <img src="{{ $album['cover']['thumb'] }}" alt="{{ $album['title'] }} — {{ $album['description'] }}" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                        @endif
                    </span>
                    <span class="mt-3 block font-display text-sm font-semibold text-white group-hover:text-brand-400">{{ $album['title'] }}</span>
                    <span class="block text-xs text-night-400">{{ $album['count'] }} photos</span>
                </a>
            </li>
        @endforeach
    </ul>
    @endif
    <div class="mt-10 flex justify-center">
        <a href="{{ route('portfolio') }}" wire:navigate class="btn-line text-white">View the full portfolio <flux:icon.arrow-right variant="micro" /></a>
    </div>
</div>
