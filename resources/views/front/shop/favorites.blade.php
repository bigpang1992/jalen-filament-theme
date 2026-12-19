@extends('front.layouts.app')

@php
    $title = __('front.shop.favorites');
    $description = __('front.shop.favorites');
@endphp

@section('content')
@include('front.shop.partials-flash')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.favorites') }}</h1>
    <div class="jf-mall-grid">
        @forelse ($favorites as $favorite)
            @if ($favorite->product)
                @include('front.shop.partials-card', ['product' => $favorite->product])
            @endif
        @empty
            <p>{{ __('front.shop.favorites_empty') }}</p>
        @endforelse
    </div>
</section>
@endsection
