<nav class="jf-m-segment" aria-label="{{ __('front.forum.search_scope') }}">
    @foreach (['threads', 'products'] as $scope)
        <a class="{{ $active === $scope ? 'is-active' : '' }}" href="{{ route('front.cms.search', ['q' => $term, 'type' => $scope]) }}" @if ($active === $scope) aria-current="page" @endif>{{ __('front.forum.search_'.$scope) }}</a>
    @endforeach
</nav>
