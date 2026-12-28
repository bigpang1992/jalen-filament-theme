@php
    $scoped = ! empty($forumSearch) || \App\Support\AppModules::hasForum();
@endphp
<form class="jf-m-searchbar jf-m-shop-search" method="get" action="{{ route('front.cms.search') }}" role="search">
    @if ($scoped)
        <input type="hidden" name="type" value="products">
    @endif
    <input type="search" name="q" value="{{ $term ?? '' }}" maxlength="{{ $scoped ? 60 : 80 }}" enterkeyhint="search"
        placeholder="{{ __('front.shop.search_placeholder') }}" aria-label="{{ __('front.cms.search') }}">
    <button type="submit" aria-label="{{ __('front.cms.search_submit') }}"><x-m::icon name="search" /></button>
</form>
