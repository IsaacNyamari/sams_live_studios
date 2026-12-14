@props([
    'eyebrow' => null,
    'title',
    'intro' => null,
    'light' => false,
    'as' => 'h2',
])

<div {{ $attributes->class('max-w-2xl') }}>
    @if ($eyebrow)
        <p @class(['flex items-center gap-3', 'eyebrow' => ! $light, 'eyebrow-dark' => $light])>
            <span @class(['h-px w-8', 'bg-brand-500' => ! $light, 'bg-brand-700' => $light]) aria-hidden="true"></span>{{ $eyebrow }}
        </p>
    @endif
    <{{ $as }} @class(['display mt-4 text-3xl leading-tight sm:text-4xl', 'text-white' => ! $light, 'text-night-950' => $light])>{{ $title }}</{{ $as }}>
    @if ($intro)
        <p @class(['mt-5 text-base leading-relaxed sm:text-lg', 'text-night-300' => ! $light, 'text-night-600' => $light])>{{ $intro }}</p>
    @endif
</div>
