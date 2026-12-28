@extends('front.mobile.layouts.app')

@php
    use Illuminate\Contracts\Pagination\Paginator;

    $title = __('front.cms.search');
    $description = __('front.shop.search_placeholder');
    $paged = $products instanceof Paginator;
@endphp

@section('content')
<x-m::page :title="$title">
    @include('front.mobile.shop.browse.search')
    @if (! empty($forumSearch))
        @include('front.mobile.forum.partials.search-tabs', ['active' => 'products', 'term' => $term])
    @endif
    @if ($term === '')
        <x-m::empty :message="__('front.cms.search_empty_query')" />
    @elseif ($paged && $products->isEmpty())
        <x-m::empty :message="__('front.cms.search_none')" />
    @else
        @include('front.mobile.shop.browse.products', ['gridItems' => $paged ? collect($products->items()) : $products, 'gridQuiet' => true])
        @if ($paged)
            {{ $products->links('front.mobile.pagination') }}
        @endif
    @endif
</x-m::page>
@endsection
