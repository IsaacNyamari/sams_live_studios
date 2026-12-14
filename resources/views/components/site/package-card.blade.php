@props(['package'])

@php($featured = $package['featured'] ?? false)

<article {{ $attributes->class(['relative flex flex-col p-8 sm:p-10', 'bg-night-950 text-night-300' => $featured, 'bg-paper text-night-600' => ! $featured]) }}>
    @if ($featured)
        <p class="absolute top-0 right-8 -translate-y-px bg-brand-600 px-3 py-1 font-display text-[0.65rem] font-semibold tracking-[0.18em] text-white uppercase">Most booked</p>
    @endif
    <h3 @class(['font-display text-2xl font-semibold', 'text-white' => $featured, 'text-night-950' => ! $featured])>{{ $package['name'] }}</h3>
    <p class="mt-3 leading-relaxed">{{ $package['description'] }}</p>
    <ul @class(['mt-8 flex-1 space-y-3 border-t pt-8 text-sm', 'border-white/10' => $featured, 'border-night-950/10' => ! $featured])>
        @foreach ($package['features'] as $feature)
            <li class="flex gap-3">
                <flux:icon.check variant="micro" @class(['mt-0.5 shrink-0', 'text-brand-400' => $featured, 'text-brand-700' => ! $featured]) />
                <span @class(['text-night-200' => $featured, 'text-night-800' => ! $featured])>{{ $feature }}</span>
            </li>
        @endforeach
    </ul>
    <a
        href="{{ route('contact', ['enquiry' => 'package-'.$package['key']]) }}"
        wire:navigate
        @class([
            'mt-10 inline-flex items-center justify-center gap-2 rounded-sm px-5 py-3 font-display text-sm font-semibold transition-colors',
            'bg-brand-600 text-white hover:bg-brand-700' => $featured,
            'border border-night-950/20 text-night-950 hover:border-night-950' => ! $featured,
        ])
    >
        Request a quote <flux:icon.arrow-right variant="micro" />
    </a>
</article>
