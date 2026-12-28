@extends('front.mobile.layouts.app')

@php
    $title = __('front.shop.group');
    $description = __('front.shop.group');
@endphp

@section('content')
<x-m::page :title="$title">
    @include('front.mobile.shop.browse.products', ['gridItems' => $products->getCollection(), 'gridGroup' => true])
    {{ $products->links('front.mobile.pagination') }}
</x-m::page>
@endsection
