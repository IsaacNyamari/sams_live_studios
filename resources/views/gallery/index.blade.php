<x-gallery.layout
    :title="__('Gallery')"
    :description="__('Photos from our events, projects and activities.')"
    :og-image="$albums->first()?->cover?->url('large')"
>
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16">
        <header class="max-w-2xl">
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('Gallery') }}</h1>
            <p class="mt-3 text-base text-current/80">{{ __('Photos from our events, projects and activities.') }}</p>
        </header>

        @if ($albums->isEmpty())
            <div class="mt-12 rounded-2xl border border-dashed border-current/25 px-6 py-20 text-center">
                <svg class="mx-auto size-10 text-current/50" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Zm10.5-12.75h.008v.008h-.008V8.25Z" /></svg>
                <p class="mt-4 text-lg font-medium">{{ __('No albums yet') }}</p>
                <p class="mt-1 text-sm text-current/70">{{ __('New photos are on the way. Please check back soon.') }}</p>
            </div>
        @else
            <ul class="mt-10 grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach ($albums as $album)
                    @php($cover = ($album->cover && $album->cover->isReady()) ? $album->cover : $album->publishedImages->first()?->media)
                    <li>
                        <a href="{{ route('gallery.show', $album->slug) }}" class="group block focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-current rounded-2xl">
                            <div class="aspect-[4/3] overflow-hidden rounded-2xl bg-current/5">
                                @if ($cover)
                                    <x-media.picture :media="$cover" variant="medium" alt=""
                                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                        :lazy="! $loop->first"
                                        img-class="size-full object-cover transition duration-500 motion-safe:group-hover:scale-105" />
                                @endif
                            </div>
                            <h2 class="mt-4 text-lg font-semibold group-hover:underline">{{ $album->title }}</h2>
                            <p class="mt-0.5 text-sm text-current/70">{{ trans_choice(':count photo|:count photos', $album->published_images_count, ['count' => $album->published_images_count]) }}</p>
                            @if ($album->description)
                                <p class="mt-2 line-clamp-2 text-sm text-current/80">{{ $album->description }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12">{{ $albums->links('gallery.pagination') }}</div>
        @endif
    </div>
</x-gallery.layout>
