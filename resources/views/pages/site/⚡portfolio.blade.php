<?php

use App\Support\Portfolio;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** Category filter, e.g. "Weddings". Empty shows everything. */
    #[Url(as: 'category', except: '')]
    public string $category = '';

    /** Slug of the album open in the viewer; pushed to history so Back closes it. */
    #[Url(as: 'album', except: '', history: true)]
    public string $album = '';

    public function mount(): void
    {
        if ($this->category !== '' && ! in_array($this->category, Portfolio::categories(), true)) {
            $this->category = '';
        }

        if ($this->album !== '' && Portfolio::find($this->album) === null) {
            $this->album = '';
        }
    }

    public function filter(string $category = ''): void
    {
        $this->category = in_array($category, Portfolio::categories(), true) ? $category : '';
    }

    public function open(string $slug): void
    {
        $this->album = Portfolio::find($slug) ? $slug : '';
    }

    public function close(): void
    {
        $this->album = '';
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    #[Computed]
    public function albums()
    {
        return Portfolio::albums()
            ->when($this->category !== '', fn ($albums) => $albums->where('category', $this->category))
            ->values();
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function current(): ?array
    {
        return Portfolio::find($this->album ?: null);
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        return ['categories' => Portfolio::categories()];
    }
};
?>

<div x-data x-effect="document.documentElement.classList.toggle('overflow-hidden', !! $wire.album)">
    <x-site.page-header
        eyebrow="Our work"
        title="Featured productions."
        intro="Weddings, conferences, church celebrations and the work behind the scenes. Open any album to see the full gallery."
        image="images/site/portfolio/1795540040_5_6b05c448c8e5b.webp"
        image-alt="Camera rolling during a church service"
    />

    <section class="bg-night-950 py-14 sm:py-20">
        <div class="site-container">
            {{-- Filters --}}
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter albums by category">
                <button
                    type="button"
                    wire:click="filter('')"
                    aria-pressed="{{ $category === '' ? 'true' : 'false' }}"
                    @class(['rounded-sm px-4 py-2 font-display text-sm font-medium transition-colors', 'bg-white text-night-950' => $category === '', 'border border-white/15 text-night-300 hover:border-white/40 hover:text-white' => $category !== ''])
                >All work</button>
                @foreach ($categories as $item)
                    <button
                        type="button"
                        wire:key="cat-{{ $item }}"
                        wire:click="filter(@js($item))"
                        aria-pressed="{{ $category === $item ? 'true' : 'false' }}"
                        @class(['rounded-sm px-4 py-2 font-display text-sm font-medium transition-colors', 'bg-white text-night-950' => $category === $item, 'border border-white/15 text-night-300 hover:border-white/40 hover:text-white' => $category !== $item])
                    >{{ $item }}</button>
                @endforeach
                <span wire:loading wire:target="filter" class="ml-2 text-xs text-night-400">Loading…</span>
            </div>

            {{-- Albums --}}
            <ul class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-60" wire:target="filter">
                @forelse ($this->albums as $item)
                    <li wire:key="album-{{ $item['slug'] }}">
                        <button type="button" wire:click="open('{{ $item['slug'] }}')" class="group block w-full text-left">
                            <span class="relative block aspect-[4/3] overflow-hidden rounded-sm bg-night-800">
                                <img src="{{ $item['cover']['thumb'] }}" alt="" loading="lazy" class="size-full object-cover transition-transform duration-700 group-hover:scale-105">
                                <span class="absolute top-3 left-3 rounded-[2px] bg-night-950/85 px-2 py-1 font-display text-[0.65rem] font-semibold tracking-[0.16em] text-white uppercase">{{ $item['category'] }}</span>
                                <span class="absolute right-3 bottom-3 flex items-center gap-1.5 rounded-[2px] bg-night-950/85 px-2 py-1 text-xs text-white">
                                    <flux:icon.photo variant="micro" class="size-3.5" /> {{ count($item['photos']) }}
                                </span>
                            </span>
                            <span class="mt-4 block font-display text-lg font-semibold text-white group-hover:text-brand-400">{{ $item['title'] }}</span>
                            <span class="mt-1 block text-sm text-night-300">{{ $item['description'] }}</span>
                        </button>
                    </li>
                @empty
                    <li class="col-span-full py-16 text-center text-night-300">No albums in this category yet.</li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Album viewer --}}
    @if ($this->current)
        <div
            wire:key="viewer-{{ $this->current['slug'] }}"
            class="fixed inset-0 z-[60] overflow-y-auto bg-night-950/98"
            role="dialog"
            aria-modal="true"
            aria-labelledby="album-title"
            x-data="{
                photos: @js(array_column($this->current['photos'], 'full')),
                index: null,
                show(i) { this.index = i },
                next() { this.index = (this.index + 1) % this.photos.length },
                prev() { this.index = (this.index - 1 + this.photos.length) % this.photos.length },
            }"
            x-init="$nextTick(() => $refs.close.focus())"
            x-on:keydown.escape.window="index !== null ? index = null : $wire.close()"
            x-on:keydown.arrow-right.window="index !== null && next()"
            x-on:keydown.arrow-left.window="index !== null && prev()"
        >
            <div class="site-container py-8 sm:py-12">
                <div class="flex items-start justify-between gap-6 border-b border-white/10 pb-6">
                    <div>
                        <p class="eyebrow">{{ $this->current['category'] }} · {{ count($this->current['photos']) }} photos</p>
                        <h2 id="album-title" class="display mt-3 text-2xl text-white sm:text-3xl">{{ $this->current['title'] }}</h2>
                        <p class="mt-2 text-night-300">{{ $this->current['description'] }}</p>
                    </div>
                    <button type="button" x-ref="close" wire:click="close" class="inline-flex shrink-0 items-center gap-2 rounded-sm border border-white/20 px-4 py-2 font-display text-sm font-semibold text-white hover:border-white">
                        <flux:icon.x-mark variant="micro" /> Close
                    </button>
                </div>

                <ul class="mt-8 columns-1 gap-4 sm:columns-2 lg:columns-3">
                    @foreach ($this->current['photos'] as $photo)
                        <li class="mb-4 break-inside-avoid" wire:key="photo-{{ $loop->index }}">
                            <button type="button" x-on:click="show({{ $loop->index }})" class="block w-full overflow-hidden rounded-sm bg-night-800" aria-label="View photo {{ $loop->iteration }} of {{ count($this->current['photos']) }}">
                                <img src="{{ $photo['thumb'] }}" alt="{{ $this->current['title'] }} — photo {{ $loop->iteration }}" loading="lazy" class="w-full transition-opacity hover:opacity-85">
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Lightbox --}}
            <div x-show="index !== null" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-black/95 p-4" x-on:click.self="index = null">
                <img x-bind:src="index !== null ? photos[index] : ''" alt="{{ $this->current['title'] }}" class="max-h-[85vh] max-w-full rounded-sm object-contain">
                <button type="button" x-on:click="prev()" class="absolute top-1/2 left-2 -translate-y-1/2 p-3 text-white/80 hover:text-white sm:left-6" aria-label="Previous photo"><flux:icon.chevron-left class="size-8" /></button>
                <button type="button" x-on:click="next()" class="absolute top-1/2 right-2 -translate-y-1/2 p-3 text-white/80 hover:text-white sm:right-6" aria-label="Next photo"><flux:icon.chevron-right class="size-8" /></button>
                <button type="button" x-on:click="index = null" class="absolute top-4 right-4 p-2 text-white/80 hover:text-white" aria-label="Close photo"><flux:icon.x-mark class="size-7" /></button>
                <p class="absolute bottom-5 left-1/2 -translate-x-1/2 text-sm text-white/70 tabular-nums" x-text="(index + 1) + ' / ' + photos.length"></p>
            </div>
        </div>
    @endif

    <x-site.cta
        eyebrow="Your event, next"
        title="Let's capture your next moment."
        text="Weddings, ordinations, conferences, concerts and brand shoots — tell us about your event and we'll put together the right crew."
    />
</div>
