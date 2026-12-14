<x-gallery.layout
    :title="$album->title.' · '.__('Gallery')"
    :description="$album->description ? \Illuminate\Support\Str::limit($album->description, 155) : null"
    :og-image="$album->cover?->url('large')"
>
    @if ($isPreview)
        <div class="bg-amber-100 px-4 py-2 text-center text-sm text-amber-900" role="status">
            {{ __('Draft preview: this album is not published. Only signed-in gallery managers can see this page.') }}
        </div>
    @endif

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-sm text-current/70">
            <a href="{{ route('gallery.index') }}" class="hover:underline">{{ __('Gallery') }}</a>
            <span aria-hidden="true" class="mx-1">/</span>
            <span aria-current="page">{{ $album->title }}</span>
        </nav>

        <header class="mt-4 max-w-3xl">
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ $album->title }}</h1>
            @if ($album->description)
                <p class="mt-3 whitespace-pre-line text-base text-current/80">{{ $album->description }}</p>
            @endif
        </header>

        @if ($images->isEmpty())
            <div class="mt-12 rounded-2xl border border-dashed border-current/25 px-6 py-20 text-center">
                <p class="text-lg font-medium">{{ __('No photos in this album yet') }}</p>
                <p class="mt-1 text-sm text-current/70">{{ __('Please check back soon.') }}</p>
                <a href="{{ route('gallery.index') }}" class="mt-6 inline-block text-sm font-medium underline">{{ __('Browse all albums') }}</a>
            </div>
        @else
            {{-- Masonry via CSS columns: no cropping, intrinsic sizes prevent layout shift. --}}
            <ul class="mt-10 columns-2 gap-3 sm:gap-4 md:columns-3 xl:columns-4" role="list" data-gallery-grid>
                @foreach ($images as $i => $image)
                    <li class="mb-3 break-inside-avoid sm:mb-4">
                        <figure>
                            <a href="{{ $image->media->is_animated ? $image->media->masterUrl() : $image->media->url('large') }}"
                               data-lightbox-index="{{ $loop->index }}"
                               class="group block overflow-hidden rounded-xl bg-current/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current"
                               aria-label="{{ __('Open photo :n of :total: :alt', ['n' => $images->firstItem() + $loop->index, 'total' => $images->total(), 'alt' => $image->media->altText()]) }}">
                                <x-media.picture :media="$image->media" variant="thumb"
                                    sizes="(min-width: 1280px) 25vw, (min-width: 768px) 33vw, 50vw"
                                    :lazy="$loop->index > 3"
                                    img-class="h-auto w-full transition duration-300 motion-safe:group-hover:scale-[1.03] motion-safe:group-hover:opacity-95" />
                            </a>
                            @if ($image->displayCaption())
                                <figcaption class="mt-1.5 px-0.5 text-xs text-current/80">{{ $image->displayCaption() }}</figcaption>
                            @endif
                        </figure>
                    </li>
                @endforeach
            </ul>

            <div class="mt-12">{{ $images->links('gallery.pagination') }}</div>

            {{-- Lightbox --}}
            <div id="lightbox" role="dialog" aria-modal="true" aria-labelledby="lightbox-label" hidden
                 class="fixed inset-0 z-50 flex flex-col bg-black/95 text-white">
                <h2 id="lightbox-label" class="sr-only">{{ __('Photo viewer') }}</h2>
                <div class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                    <span data-lb-counter aria-live="polite"></span>
                    <button type="button" data-lb-close class="rounded-full p-2 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Close (Esc)') }}">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                <div data-lb-stage class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16">
                    <button type="button" data-lb-prev class="absolute start-2 top-1/2 z-10 -translate-y-1/2 rounded-full bg-black/40 p-3 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Previous photo') }}">
                        <svg class="size-6 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                    </button>
                    <picture data-lb-picture class="flex max-h-full max-w-full items-center justify-center">
                        <source type="image/webp" data-lb-source>
                        <img data-lb-img alt="" class="max-h-[calc(100vh-11rem)] max-w-full object-contain" sizes="100vw">
                    </picture>
                    <button type="button" data-lb-next class="absolute end-2 top-1/2 z-10 -translate-y-1/2 rounded-full bg-black/40 p-3 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-white" aria-label="{{ __('Next photo') }}">
                        <svg class="size-6 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                    </button>
                </div>
                <div class="mx-auto min-h-16 w-full max-w-3xl px-4 py-3 text-center">
                    <p data-lb-title class="font-medium"></p>
                    <p data-lb-caption class="text-sm text-white/80"></p>
                    <p data-lb-description class="mt-1 text-xs text-white/60"></p>
                </div>
            </div>

            <script type="application/json" id="lightbox-data">@json($lightbox)</script>
            <script>
                (() => {
                    const root = document.getElementById('lightbox')
                    if (!root || root.dataset.ready) return
                    root.dataset.ready = '1'

                    const items = JSON.parse(document.getElementById('lightbox-data').textContent)
                    const $ = (sel) => root.querySelector(sel)
                    const img = $('[data-lb-img]'), source = $('[data-lb-source]')
                    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    let index = 0, opener = null, touchX = null

                    const preload = (i) => {
                        const it = items[(i + items.length) % items.length]
                        if (!it || it.animated) return
                        const p = new Image()
                        p.sizes = '100vw'
                        p.srcset = it.srcset
                        p.src = it.src
                    }

                    const render = () => {
                        const it = items[index]
                        if (!reduceMotion) { img.style.opacity = '0'; img.style.transition = 'opacity .2s' }
                        source.srcset = (!it.animated && it.webpSrcset) ? it.webpSrcset : ''
                        img.srcset = it.animated ? '' : it.srcset
                        img.src = it.src
                        img.alt = it.alt || ''
                        img.width = it.width
                        img.height = it.height
                        $('[data-lb-title]').textContent = it.title || ''
                        $('[data-lb-caption]').textContent = it.caption || ''
                        $('[data-lb-description]').textContent = it.description || ''
                        $('[data-lb-counter]').textContent = (index + 1) + ' / ' + items.length
                        const single = items.length < 2
                        $('[data-lb-prev]').hidden = single
                        $('[data-lb-next]').hidden = single
                        preload(index + 1)
                        preload(index - 1)
                    }
                    img.addEventListener('load', () => { img.style.opacity = '1' })

                    const open = (i, trigger) => {
                        index = i
                        opener = trigger
                        render()
                        root.hidden = false
                        document.documentElement.style.overflow = 'hidden'
                        $('[data-lb-close]').focus()
                    }
                    const close = () => {
                        root.hidden = true
                        document.documentElement.style.overflow = ''
                        img.removeAttribute('src')
                        img.removeAttribute('srcset')
                        opener?.focus()
                    }
                    const go = (step) => { index = (index + step + items.length) % items.length; render() }

                    document.querySelectorAll('[data-lightbox-index]').forEach((a) => {
                        a.addEventListener('click', (e) => {
                            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return
                            e.preventDefault()
                            open(Number(a.dataset.lightboxIndex), a)
                        })
                    })

                    $('[data-lb-close]').addEventListener('click', close)
                    $('[data-lb-prev]').addEventListener('click', () => go(-1))
                    $('[data-lb-next]').addEventListener('click', () => go(1))
                    root.addEventListener('click', (e) => { if (e.target === root || e.target.hasAttribute('data-lb-stage')) close() })

                    root.addEventListener('keydown', (e) => {
                        const rtl = document.dir === 'rtl'
                        if (e.key === 'Escape') { e.preventDefault(); close() }
                        else if (e.key === 'ArrowRight') { e.preventDefault(); go(rtl ? -1 : 1) }
                        else if (e.key === 'ArrowLeft') { e.preventDefault(); go(rtl ? 1 : -1) }
                        else if (e.key === 'Tab') {
                            // Focus trap.
                            const f = [...root.querySelectorAll('button')].filter((b) => !b.hidden)
                            const first = f[0], last = f[f.length - 1]
                            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus() }
                            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
                        }
                    })

                    root.addEventListener('touchstart', (e) => { touchX = e.changedTouches[0].clientX }, { passive: true })
                    root.addEventListener('touchend', (e) => {
                        if (touchX === null) return
                        const dx = e.changedTouches[0].clientX - touchX
                        if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1)
                        touchX = null
                    })
                })()
            </script>
        @endif
    </div>
</x-gallery.layout>
