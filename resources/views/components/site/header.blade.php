@php
    $nav = [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'About', 'route' => 'about'],
        ['label' => 'Services', 'route' => 'services'],
        ['label' => 'Portfolio', 'route' => 'portfolio'],
        ['label' => 'Gallery', 'route' => 'gallery.index'],
        ['label' => 'Live', 'route' => 'live'],
        ['label' => 'Contact', 'route' => 'contact'],
    ];
@endphp

<header
    x-data="{ open: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 8"
    x-on:scroll.window.passive="scrolled = window.scrollY > 8"
    x-on:livewire:navigating.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
    class="relative border-b transition-colors duration-200"
    {{-- No backdrop-filter while the menu is open: it would trap the fixed mobile panel inside the header. --}}
    :class="open ? 'border-white/10 bg-night-950' : (scrolled ? 'border-white/10 bg-night-950/95 backdrop-blur' : 'border-transparent bg-night-950')"
>
    {{-- Utility bar --}}
    <div class="hidden border-b border-white/5 text-xs text-night-300 lg:block">
        <div class="site-container flex h-9 items-center justify-between">
            <p class="flex items-center gap-2">
                <flux:icon.map-pin variant="micro" class="text-night-400" />
                {{ config('site.contact.address') }}
            </p>
            <div class="flex items-center gap-6">
                @foreach (config('site.contact.phones') as $phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="hover:text-white">{{ $phone }}</a>
                @endforeach
                <a href="mailto:{{ config('site.contact.emails.general') }}" class="hover:text-white">{{ config('site.contact.emails.general') }}</a>
                <span class="h-3 w-px bg-white/15" aria-hidden="true"></span>
                <x-site.social class="gap-3" icon-class="size-3.5" />
            </div>
        </div>
    </div>

    <div class="site-container flex h-16 items-center justify-between gap-6 lg:h-20">
        <a href="{{ route('home') }}" wire:navigate class="flex shrink-0 items-center gap-3" aria-label="{{ config('site.name') }} — home">
            <img src="{{ asset('images/site/logo-mark.png') }}" alt="" width="40" height="41" class="size-9 lg:size-10">
            <span class="font-display leading-none text-white">
                <span class="block text-[0.95rem] font-semibold tracking-wide uppercase">Sam's <span class="text-brand-500">Live</span> Studios</span>
                <span class="mt-1 hidden text-[0.65rem] tracking-[0.18em] text-night-300 uppercase sm:block">Bringing every moment to live</span>
            </span>
        </a>

        <nav aria-label="Main" class="hidden lg:block">
            <ul class="flex items-center gap-1">
                @foreach ($nav as $item)
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            wire:navigate
                            @if ($item['route'] === 'home') wire:current.exact="!text-white after:!scale-x-100" @else wire:current="!text-white after:!scale-x-100" @endif
                            class="relative px-3 py-2 font-display text-sm font-medium text-night-300 transition-colors after:absolute after:inset-x-3 after:-bottom-0.5 after:h-0.5 after:origin-left after:scale-x-0 after:bg-brand-500 after:transition-transform hover:text-white"
                        >
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @if (Route::has('bookings.mine'))
                @if (auth()->user()?->cannot('bookings.manage') ?? false)
                    <a href="{{ route('bookings.mine') }}" wire:navigate wire:current="!text-white" class="hidden px-3 py-2 font-display text-sm font-medium whitespace-nowrap text-night-300 hover:text-white xl:inline-flex">My bookings</a>
                @endif
            @endif
            <a href="{{ route('donate') }}" wire:navigate wire:current="!text-white" class="hidden px-3 py-2 font-display text-sm font-medium whitespace-nowrap text-night-300 hover:text-white xl:inline-flex">
                Support us
            </a>
            <x-site.book-link class="btn-brand hidden !py-2.5 whitespace-nowrap sm:inline-flex">Book a session</x-site.book-link>

            <button
                type="button"
                class="-mr-2 inline-flex size-11 items-center justify-center text-white lg:hidden"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="mobile-menu"
            >
                <span class="sr-only" x-text="open ? 'Close menu' : 'Open menu'">Open menu</span>
                <flux:icon.bars-2 x-show="!open" />
                <flux:icon.x-mark x-show="open" x-cloak />
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div
        id="mobile-menu"
        x-show="open"
        x-cloak
        x-transition:enter="transition duration-200 ease-out"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-x-0 top-16 bottom-0 overflow-y-auto border-t border-white/10 bg-night-950 lg:hidden"
    >
        <nav aria-label="Mobile" class="site-container flex min-h-full flex-col py-6">
            <ul class="divide-y divide-white/10 border-b border-white/10">
                @foreach ($nav as $i => $item)
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            wire:navigate
                            @if ($item['route'] === 'home') wire:current.exact="!text-white [&>span:first-child]:!text-brand-400" @else wire:current="!text-white [&>span:first-child]:!text-brand-400" @endif
                            class="flex items-baseline gap-4 py-4 font-display text-2xl font-semibold text-night-200"
                        >
                            <span class="w-6 text-xs font-medium text-night-400 tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('donate') }}" wire:navigate class="flex items-baseline gap-4 py-4 font-display text-2xl font-semibold text-night-200">
                        <span class="w-6 text-xs font-medium text-night-400 tabular-nums">{{ str_pad(count($nav) + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        Support the studio
                    </a>
                </li>
                @if (Route::has('bookings.mine'))
                    @if (auth()->user()?->cannot('bookings.manage') ?? false)
                        <li>
                            <a href="{{ route('bookings.mine') }}" wire:navigate class="flex items-baseline gap-4 py-4 font-display text-2xl font-semibold text-night-200">
                                <span class="w-6 text-xs font-medium text-night-400 tabular-nums">{{ str_pad(count($nav) + 2, 2, '0', STR_PAD_LEFT) }}</span>
                                My bookings
                            </a>
                        </li>
                    @endif
                @endif
            </ul>

            <x-site.book-link class="btn-brand mt-8 w-full !py-4">Book a session</x-site.book-link>

            <div class="mt-auto space-y-2 pt-10 text-sm text-night-300">
                @foreach (config('site.contact.phones') as $phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="block hover:text-white">{{ $phone }}</a>
                @endforeach
                <a href="mailto:{{ config('site.contact.emails.general') }}" class="block hover:text-white">{{ config('site.contact.emails.general') }}</a>
                <x-site.social class="gap-5 pt-4" icon-class="size-5" />
            </div>
        </nav>
    </div>
</header>
