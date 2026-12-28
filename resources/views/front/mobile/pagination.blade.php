@if ($paginator->hasPages())
    <nav class="jf-m-pager" aria-label="{{ __('pagination.navigation') }}">
        <div class="jf-m-pager__row">
            @if ($paginator->onFirstPage())
                <span class="jf-m-pager__btn is-disabled">{{ __('pagination.previous') }}</span>
            @else
                <a class="jf-m-pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('pagination.previous') }}</a>
            @endif
            <span class="jf-m-pager__now" aria-current="page" dir="ltr">
                {{ $paginator->currentPage() }}@if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) / {{ $paginator->lastPage() }}@endif
            </span>
            @if ($paginator->hasMorePages())
                <a class="jf-m-pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('pagination.next') }}</a>
            @else
                <span class="jf-m-pager__btn is-disabled">{{ __('pagination.next') }}</span>
            @endif
        </div>
        @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <details class="jf-m-pager__jump">
                <summary>{{ __('pagination.showing', ['first' => $paginator->firstItem() ?? 0, 'last' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</summary>
                <div class="jf-m-pager__pages">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span>{{ $element }}</span>
                        @endif
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="is-current">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>
            </details>
        @endif
    </nav>
@endif
