@props([
    'eyebrow' => "Let's create something exceptional",
    'title' => 'Your production deserves a premium finish.',
    'text' => "Tell us what you're planning and we'll help you choose the right cameras, crew, studio, audio and streaming solution for the job.",
])

<section class="relative overflow-hidden bg-brand-600 text-white">
    <div class="pointer-events-none absolute -right-24 -bottom-40 size-[28rem] opacity-[0.08]" aria-hidden="true">
        <img src="{{ asset('images/site/logo-mark.png') }}" alt="" class="size-full object-contain brightness-0 invert" loading="lazy">
    </div>
    <div class="site-container relative grid gap-10 py-16 sm:py-20 lg:grid-cols-12 lg:items-end">
        <div class="lg:col-span-8">
            <p class="font-display text-[0.7rem] font-semibold tracking-[0.22em] text-white/80 uppercase">{{ $eyebrow }}</p>
            <h2 class="display mt-4 text-3xl leading-tight sm:text-4xl lg:text-5xl">{{ $title }}</h2>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg">{{ $text }}</p>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row lg:col-span-4 lg:justify-end">
            @if (trim($slot) !== '')
                {{ $slot }}
            @else
                <a href="{{ route('contact') }}" wire:navigate class="inline-flex items-center justify-center gap-2 rounded-sm bg-white px-5 py-3 font-display text-sm font-semibold text-night-950 transition-colors hover:bg-paper">
                    Get a quote <flux:icon.arrow-right variant="micro" />
                </a>
                <a href="{{ route('about') }}" wire:navigate class="btn-line text-white">Meet the studio</a>
            @endif
        </div>
    </div>
</section>
