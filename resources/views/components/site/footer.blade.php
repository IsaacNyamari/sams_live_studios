@php
    $columns = [
        'Studio' => [
            ['About us', route('about')],
            ['Services', route('services')],
            ['Portfolio', route('portfolio')],
            ['Gallery', route('gallery.index')],
            ['Live broadcast', route('live')],
            ['Contact us', route('contact')],
            ['Support the studio fund', route('donate')],
        ],
        'Resources' => [
            ['Book a session', 'book'],
            ['FAQs', route('faqs')],
            ['Booking policy', route('legal.booking')],
            ['Privacy policy', route('legal.privacy')],
            ['Terms of service', route('legal.terms')],
        ],
    ];
@endphp

<footer class="border-t border-white/10 bg-night-950 text-sm text-night-300">
    <div class="site-container grid gap-12 py-16 lg:grid-cols-12 lg:py-20">
        <div class="lg:col-span-4">
            <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-3">
                <img src="{{ asset('images/site/logo-mark.png') }}" alt="" width="44" height="45" loading="lazy" class="size-11">
                <span class="font-display text-base font-semibold tracking-wide text-white uppercase">Sam's <span class="text-brand-500">Live</span> Studios</span>
            </a>
            <p class="mt-6 max-w-sm leading-relaxed">
                Kenya's live production and broadcast studio — multi-camera production, live streaming, photography, videography and studio recording for brands, churches, conferences and events.
            </p>
            <x-site.social class="mt-6 gap-5" icon-class="size-5" />
        </div>

        @foreach ($columns as $heading => $links)
            <div class="lg:col-span-2">
                <h2 class="font-display text-xs font-semibold tracking-[0.18em] text-white uppercase">{{ $heading }}</h2>
                <ul class="mt-5 space-y-3">
                    @foreach ($links as $link)
                        <li>
                            @if ($link[1] === 'book')
                                <x-site.book-link :icon="false" class="hover:text-white">{{ $link[0] }}</x-site.book-link>
                            @else
                                <a href="{{ $link[1] }}" wire:navigate class="hover:text-white">{{ $link[0] }}</a>
                            @endif
                        </li>
                    @endforeach
                    @if ($heading === 'Resources' && Route::has('bookings.mine'))
                        @if (auth()->user()?->cannot('bookings.manage') ?? false)
                            <li><a href="{{ route('bookings.mine') }}" wire:navigate class="hover:text-white">My bookings</a></li>
                        @endif
                    @endif
                </ul>
            </div>
        @endforeach

        <div class="lg:col-span-4">
            <h2 class="font-display text-xs font-semibold tracking-[0.18em] text-white uppercase">Visit &amp; contact</h2>
            <address class="mt-5 space-y-3 not-italic">
                <p>{{ config('site.contact.address') }}</p>
                <p>
                    @foreach (config('site.contact.phones') as $phone)
                        <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="block hover:text-white">{{ $phone }}</a>
                    @endforeach
                </p>
                <p>
                    <a href="mailto:{{ config('site.contact.emails.general') }}" class="block hover:text-white">{{ config('site.contact.emails.general') }}</a>
                    <a href="mailto:{{ config('site.contact.emails.booking') }}" class="block hover:text-white">{{ config('site.contact.emails.booking') }}</a>
                </p>
            </address>
            <dl class="mt-6 space-y-1.5 border-t border-white/10 pt-5 text-xs">
                @foreach (config('site.contact.hours') as $row)
                    <div class="flex justify-between gap-4">
                        <dt>{{ $row['days'] }}</dt>
                        <dd class="text-night-200">{{ $row['time'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="site-container flex flex-col gap-3 py-6 text-xs text-night-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} {{ config('site.name') }}. All rights reserved.</p>
            <p class="flex gap-5">
                <a href="{{ route('legal.privacy') }}" wire:navigate class="hover:text-white">Privacy</a>
                <a href="{{ route('legal.terms') }}" wire:navigate class="hover:text-white">Terms</a>
                <a href="{{ route('legal.booking') }}" wire:navigate class="hover:text-white">Booking policy</a>
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="hover:text-white">Staff login</a>
                @endif
            </p>
        </div>
    </div>
</footer>
