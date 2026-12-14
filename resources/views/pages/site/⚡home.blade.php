<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::site')] class extends Component
{
    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'services' => array_slice(config('site.services'), 0, 4),
            'packages' => config('site.packages'),
            'capabilities' => config('site.capabilities'),
            'reel' => config('site.reel'),
        ];
    }
};
?>

<div>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-night-950">
        <div class="site-container grid gap-12 pt-12 pb-16 lg:grid-cols-12 lg:gap-8 lg:pt-20 lg:pb-24">
            <div class="flex flex-col justify-center lg:col-span-7">
                <p class="eyebrow flex items-center gap-3">
                    <span class="relative flex size-2" aria-hidden="true">
                        <span class="absolute inline-flex size-full animate-onair rounded-full bg-brand-500"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-brand-500"></span>
                    </span>
                    East Africa's premier production partner
                </p>
                <h1 class="display mt-6 text-[2.6rem] leading-[1.04] text-white sm:text-6xl lg:text-7xl">
                    We turn moments into <span class="text-brand-500">experiences.</span>
                </h1>
                <p class="mt-7 max-w-xl text-base leading-relaxed text-night-300 sm:text-lg">
                    Broadcast-quality live streaming, photography, videography and studio services built for brands, churches, conferences, creators and unforgettable events.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ config('site.booking_url') }}" target="_blank" rel="noopener" class="btn-brand !py-3.5">
                        Book a session <flux:icon.arrow-up-right variant="micro" />
                    </a>
                    <a href="{{ route('services') }}" wire:navigate class="btn-line !py-3.5 text-white">
                        Explore services <flux:icon.arrow-right variant="micro" />
                    </a>
                </div>
            </div>

            <div class="relative lg:col-span-5">
                <figure class="relative mx-auto aspect-[4/5] max-w-md overflow-hidden rounded-sm lg:max-w-none">
                    <img
                        src="{{ asset('images/site/live-production.webp') }}"
                        alt="A Sam's Live Studios engineer mixing a live concert from the production desk"
                        width="933" height="1400"
                        fetchpriority="high"
                        class="size-full object-cover"
                    >
                    <figcaption class="absolute inset-x-0 bottom-0 flex items-center justify-between bg-night-950/85 px-5 py-4 text-xs backdrop-blur">
                        <span class="flex items-center gap-2 font-display font-semibold tracking-[0.18em] whitespace-nowrap text-white uppercase">
                            <span class="rounded-[2px] bg-brand-600 px-1.5 py-0.5 text-[0.65rem] tracking-wider">On air</span>
                            Live production desk
                        </span>
                        <span class="hidden text-night-300 sm:inline">Nairobi, Kenya</span>
                    </figcaption>
                </figure>
            </div>
        </div>

        {{-- Spec strip --}}
        <div class="border-y border-white/10 bg-night-900">
            <dl class="site-container grid grid-cols-2 divide-white/10 lg:grid-cols-4 lg:divide-x">
                @foreach ([['4K', 'Production ready'], ['Multi-cam', 'Live coverage'], ['48-Ch', 'Audio mixing'], ['Multi-platform', 'Streaming']] as [$value, $label])
                    <div @class(['py-6 lg:px-8 lg:first:pl-0', 'border-b border-white/10 lg:border-b-0' => $loop->index < 2, 'pl-5 border-l border-white/10 lg:border-l-0' => $loop->odd])>
                        <dt class="text-xs tracking-[0.16em] text-night-400 uppercase">{{ $label }}</dt>
                        <dd class="mt-1 font-display text-xl font-semibold text-white sm:text-2xl">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- What we do --}}
    <section class="bg-night-950 py-20 sm:py-28">
        <div class="site-container grid gap-14 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <div class="lg:sticky lg:top-32">
                    <x-site.section-heading
                        eyebrow="What we do"
                        title="Production without compromise."
                        intro="From the first camera setup to the final stream, we combine creative direction, reliable technology and professional execution to make every production look and sound exceptional."
                    />
                    <a href="{{ route('services') }}" wire:navigate class="link-arrow mt-8">
                        All services &amp; packages <flux:icon.arrow-right variant="micro" />
                    </a>
                </div>
            </div>

            <ol class="divide-y divide-white/10 border-y border-white/10 lg:col-span-8">
                @foreach ($services as $service)
                    <li wire:key="service-{{ $service['slug'] }}">
                        <a href="{{ route('services') }}#{{ $service['slug'] }}" wire:navigate class="group grid gap-5 py-7 sm:grid-cols-[auto_1fr_11rem] sm:items-center sm:gap-8">
                            <span class="font-display text-sm font-semibold text-brand-400 tabular-nums">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span>
                                <span class="block font-display text-xl font-semibold text-white transition-colors group-hover:text-brand-400 sm:text-2xl">{{ $service['title'] }}</span>
                                <span class="mt-2 block text-night-300">{{ $service['summary'] }}</span>
                            </span>
                            <span class="relative block aspect-[3/2] overflow-hidden rounded-sm bg-night-800">
                                <img src="{{ asset($service['image']) }}" alt="{{ $service['title'] }}" loading="lazy" class="size-full object-cover {{ $service['image_position'] ?? '' }} transition-transform duration-500 group-hover:scale-105">
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Reel --}}
    <section class="border-t border-white/10 bg-night-900 py-20 sm:py-28">
        <div class="site-container">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <x-site.section-heading
                    eyebrow="Live broadcast feed"
                    title="Experience our production live."
                    intro="See our multi-camera workflow in action. When we aren't broadcasting a live event, watch a recent studio session."
                />
                <a href="{{ route('live') }}" wire:navigate class="link-arrow shrink-0">Go to the live page <flux:icon.arrow-right variant="micro" /></a>
            </div>

            <div class="mt-12 grid gap-px overflow-hidden rounded-sm border border-white/10 bg-white/10 lg:grid-cols-12">
                <x-site.video-embed :id="$reel['youtube_id']" :title="$reel['title']" :poster="asset($reel['poster'])" class="lg:col-span-9" />
                <dl class="grid grid-cols-2 gap-px bg-white/10 lg:col-span-3 lg:grid-cols-1">
                    @foreach ($capabilities as $capability)
                        <div class="flex flex-col justify-center bg-night-900 px-6 py-6">
                            <dt class="order-2 mt-1 text-xs tracking-[0.14em] text-night-400 uppercase">{{ $capability['label'] }}</dt>
                            <dd class="order-1 font-display text-3xl font-semibold text-white">{{ $capability['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- Selected work --}}
    <section class="bg-night-950 py-20 sm:py-28">
        <div class="site-container">
            <x-site.section-heading
                eyebrow="Selected work"
                title="Built for the moments that matter."
                intro="Studio sessions, live events, branded content and visual storytelling — produced with a premium finish from concept to delivery."
            />

            <div class="mt-12 grid gap-5 md:grid-cols-3">
                @foreach ([
                    ['Live Production', 'Multi-camera event coverage, switching, graphics, direction and broadcast-ready delivery.', 'images/site/live-production.webp', route('services').'#live-event-production', 'A production engineer at the mixing desk during a live concert'],
                    ['Photography & Videography', 'Professional visual storytelling for weddings, conferences, brands, churches and events.', 'images/site/photography-videography.webp', route('portfolio'), 'Photographer capturing an event'],
                    ['Livestreaming', 'Reliable multi-platform streaming designed to connect your audience wherever they are.', 'images/site/livestreaming.webp', route('live'), 'Livestream production setup'],
                ] as [$title, $text, $image, $url, $alt])
                    <a href="{{ $url }}" wire:navigate class="group relative flex aspect-[4/5] flex-col justify-end overflow-hidden rounded-sm bg-night-800">
                        <img src="{{ asset($image) }}" alt="{{ $alt }}" loading="lazy" class="absolute inset-0 size-full object-cover transition-transform duration-700 group-hover:scale-105">
                        <span class="absolute inset-0 bg-linear-to-t from-night-950 via-night-950/50 to-transparent" aria-hidden="true"></span>
                        <span class="relative p-6">
                            <span class="block font-display text-xl font-semibold text-white">{{ $title }}</span>
                            <span class="mt-2 block text-sm leading-relaxed text-night-200">{{ $text }}</span>
                            <span class="mt-4 inline-flex items-center gap-1.5 font-display text-xs font-semibold tracking-wider text-brand-400 uppercase">
                                Explore <flux:icon.arrow-right variant="micro" class="transition-transform group-hover:translate-x-1" />
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>

            <livewire:site.portfolio-strip lazy />
        </div>
    </section>

    {{-- Packages --}}
    <section class="bg-paper py-20 text-night-700 sm:py-28">
        <div class="site-container">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <x-site.section-heading
                    light
                    eyebrow="Flexible packages"
                    title="Choose the production level that fits your vision."
                    intro="Clear options for creators, businesses and events. Need something custom? Talk to our team and we'll build it around your production."
                />
                <a href="{{ route('services') }}#packages" wire:navigate class="inline-flex shrink-0 items-center gap-2 font-display text-sm font-semibold text-brand-700 hover:underline underline-offset-4">Compare packages <flux:icon.arrow-right variant="micro" /></a>
            </div>

            <div class="mt-12 grid gap-px overflow-hidden rounded-sm border border-night-950/10 bg-night-950/10 md:grid-cols-3">
                @foreach ($packages as $package)
                    <x-site.package-card :package="$package" wire:key="package-{{ $package['key'] }}" />
                @endforeach
            </div>
        </div>
    </section>

    {{-- Founder --}}
    <section class="bg-night-950 py-20 sm:py-28">
        <div class="site-container grid items-center gap-12 lg:grid-cols-12">
            <figure class="lg:col-span-5">
                <div class="aspect-[4/5] overflow-hidden rounded-sm bg-night-800">
                    <img src="{{ asset('images/site/samson-mutunga.webp') }}" alt="Samson Mutunga, founder and lead producer of Sam's Live Studios" width="786" height="1200" loading="lazy" class="size-full object-cover object-top">
                </div>
                <figcaption class="mt-4 flex items-center justify-between text-sm">
                    <span class="font-display font-semibold text-white">Samson Mutunga</span>
                    <span class="text-night-400">Founder &amp; Lead Producer</span>
                </figcaption>
            </figure>
            <div class="lg:col-span-6 lg:col-start-7">
                <x-site.section-heading eyebrow="Our story" title="Redefining broadcast standards." />
                <div class="mt-6 space-y-5 text-base leading-relaxed text-night-300 sm:text-lg">
                    <p>Sam's Live Studios was founded by Samson Mutunga, a broadcast engineer with more than five years of enterprise live-television experience, to close the gap between traditional recording and premium broadcast execution.</p>
                    <p>What started as a boutique recording environment has grown into a full multi-camera production agency serving television networks, corporate clients, churches and event venues across the region.</p>
                </div>
                <a href="{{ route('about') }}" wire:navigate class="btn-line mt-9 text-white">Meet the studio <flux:icon.arrow-right variant="micro" /></a>
            </div>
        </div>
    </section>

    {{-- Support --}}
    <section class="border-y border-white/10 bg-night-900">
        <div class="site-container flex flex-col gap-6 py-12 md:flex-row md:items-center md:justify-between">
            <div class="max-w-2xl">
                <p class="eyebrow">Partner with us</p>
                <p class="mt-3 font-display text-xl font-semibold text-white sm:text-2xl">Help us advance media infrastructure in East Africa.</p>
                <p class="mt-2 text-night-300">Contributions to the Studio Fund go directly into hardware, studio acoustics and creative video tools.</p>
            </div>
            <a href="{{ route('donate') }}" wire:navigate class="btn-line shrink-0 text-white">Support the Studio Fund <flux:icon.heart variant="micro" /></a>
        </div>
    </section>

    <x-site.cta />
</div>
