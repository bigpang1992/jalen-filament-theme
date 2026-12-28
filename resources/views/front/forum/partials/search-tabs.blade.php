<nav class="jf-forum-tabs jf-forum-searchtabs" aria-label="{{ __('front.forum.search_scope') }}">
    @foreach (['threads', 'products'] as $scope)
        <a class="{{ $active === $scope ? 'is-active' : '' }}" href="{{ route('front.cms.search', ['q' => $term, 'type' => $scope]) }}">{{ __('front.forum.search_'.$scope) }}</a>
    @endforeach
</nav>
