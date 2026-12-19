@extends('front.layouts.app')

@php
    $title = __('front.cms.search');
    $description = __('front.shop.search_placeholder');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.cms.search') }}</h1>
    @if ($term === '')
        <p>{{ __('front.cms.search_empty_query') }}</p>
    @elseif ($products instanceof \Illuminate\Contracts\Pagination\Paginator && $products->isEmpty())
        <p>{{ __('front.cms.search_none') }}</p>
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
