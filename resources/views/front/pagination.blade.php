@if ($paginator->hasPages())
    <nav class="jf-site-pager__nav" role="navigation" aria-label="{{ __('pagination.navigation') }}">
        @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <p class="jf-site-pager__info">
                {{ __('pagination.showing', [
                    'first' => $paginator->firstItem() ?? 0,
                    'last' => $paginator->lastItem() ?? 0,
                    'total' => $paginator->total(),
                ]) }}
            </p>
        @endif

        <div class="jf-site-pager__links">
            @if ($paginator->onFirstPage())
                <span class="is-disabled">{{ __('pagination.previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('pagination.previous') }}</a>
            @endif

            @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="is-gap">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a>
            @else
                <span class="is-disabled">{{ __('pagination.next') }}</span>
            @endif
        </div>
    </nav>
@endif
