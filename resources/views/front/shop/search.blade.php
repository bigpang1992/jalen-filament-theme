@extends('front.layouts.app')

@php
    $title = __('front.cms.search');
    $description = __('front.shop.search_placeholder');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.cms.search') }}</h1>
    </div>
    @if (! empty($forumSearch))
        @include('front.forum.partials.search-tabs', ['active' => 'products'])
    @endif
    @if ($term === '')
        <div class="jf-mall-empty">
            <p>{{ __('front.cms.search_empty_query') }}</p>
        </div>
    @elseif ($products instanceof \Illuminate\Contracts\Pagination\Paginator && $products->isEmpty())
        <div class="jf-mall-empty">
            <p>{{ __('front.cms.search_none') }}</p>
        </div>
    @else
        <div class="jf-mall-grid">
            @foreach ($products as $product)
                @include('front.shop.partials-card', ['product' => $product])
            @endforeach
        </div>
        @if ($products instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="jf-site-pager">{{ $products->links() }}</div>
        @endif
    @endif
</section>
@endsection
