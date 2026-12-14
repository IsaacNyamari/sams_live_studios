{{-- Theme-neutral pagination: colors inherit from the surrounding page (light or dark). --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Page navigation') }}" class="flex flex-wrap items-center justify-center gap-1.5 text-sm">
        @if ($paginator->onFirstPage())
            <span class="rounded-lg px-3 py-2 text-current/40" aria-disabled="true">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg px-3 py-2 hover:bg-current/10 focus-visible:outline-2 focus-visible:outline-current">{{ __('Previous') }}</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-current/50" aria-hidden="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="min-w-9 rounded-lg border border-current/40 px-3 py-2 text-center font-semibold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="min-w-9 rounded-lg px-3 py-2 text-center text-current/80 hover:bg-current/10 focus-visible:outline-2 focus-visible:outline-current" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg px-3 py-2 hover:bg-current/10 focus-visible:outline-2 focus-visible:outline-current">{{ __('Next') }}</a>
        @else
            <span class="rounded-lg px-3 py-2 text-current/40" aria-disabled="true">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
