@props([
    'eyebrow' => null,
    'title',
    'intro' => null,
    'image' => null,
    'imageAlt' => '',
])

{{-- Interior page masthead: dark band, optional photograph on the right. --}}
<section {{ $attributes->class('relative overflow-hidden border-b border-white/10 bg-night-950') }}>
    @if ($image)
        <div class="absolute inset-y-0 right-0 hidden w-[42%] lg:block" aria-hidden="true">
            <img src="{{ asset($image) }}" alt="{{ $imageAlt }}" class="size-full object-cover opacity-70" fetchpriority="high">
            <div class="absolute inset-0 bg-linear-to-r from-night-950 via-night-950/40 to-transparent"></div>
        </div>
    @endif

    <div class="site-container relative py-16 sm:py-20 lg:py-28">
        <div class="max-w-2xl">
            @if ($eyebrow)
                <p class="eyebrow flex items-center gap-3"><span class="h-px w-8 bg-brand-500" aria-hidden="true"></span>{{ $eyebrow }}</p>
            @endif
            <h1 class="display mt-5 text-4xl leading-[1.08] text-white sm:text-5xl lg:text-6xl">{{ $title }}</h1>
            @if ($intro)
                <p class="mt-6 max-w-xl text-base leading-relaxed text-night-300 sm:text-lg">{{ $intro }}</p>
            @endif
            {{ $slot }}
        </div>
    </div>
</section>
