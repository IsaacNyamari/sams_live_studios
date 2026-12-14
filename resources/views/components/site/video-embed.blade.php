@props([
    'id',
    'title' => 'Video',
    'poster' => null,
])

{{-- Click-to-play YouTube embed: nothing loads or plays until the visitor asks for it. --}}
<div
    x-data="{ playing: false }"
    {{ $attributes->class('relative aspect-video overflow-hidden bg-night-900') }}
>
    <template x-if="playing">
        <iframe
            class="absolute inset-0 size-full"
            src="https://www.youtube-nocookie.com/embed/{{ $id }}?autoplay=1&rel=0&modestbranding=1"
            title="{{ $title }}"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
        ></iframe>
    </template>

    <button
        type="button"
        x-show="!playing"
        @click="playing = true"
        class="group absolute inset-0 flex size-full items-center justify-center"
        aria-label="Play video: {{ $title }}"
    >
        <img
            src="{{ $poster ?? 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg' }}"
            alt=""
            loading="lazy"
            class="absolute inset-0 size-full object-cover opacity-75 transition-opacity group-hover:opacity-90"
        >
        <span class="absolute inset-0 bg-night-950/30" aria-hidden="true"></span>
        <span class="relative flex size-20 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg ring-8 ring-white/10 transition-transform group-hover:scale-105">
            <flux:icon.play variant="solid" class="ml-1 size-8" />
        </span>
        <span class="absolute bottom-4 left-4 flex items-center gap-2 rounded-sm bg-night-950/80 px-3 py-1.5 font-display text-xs font-semibold tracking-wide text-white uppercase">
            <span class="size-2 rounded-full bg-brand-500" aria-hidden="true"></span>
            {{ $title }}
        </span>
    </button>
</div>
