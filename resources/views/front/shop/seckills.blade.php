@extends('front.layouts.app')

@php
    $title = __('front.shop.seckill');
    $description = __('front.shop.seckill');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <h1>{{ __('front.shop.seckill') }}</h1>
    <div class="jf-mall-grid">
        @forelse ($seckills as $seckill)
            @if ($seckill->product)
                <article class="jf-mall-card">
                    @include('front.shop.partials-card', ['product' => $seckill->product, 'price' => $seckill->price])
                    <p>{{ $seckill->isLive() ? __('front.shop.seckill_live') : __('front.shop.seckill_wait') }}</p>
                    <p>{{ __('front.shop.stock') }} {{ $seckill->qty }}</p>
                </article>
            @endif
        @empty
            <p>{{ __('front.shop.empty') }}</p>
        @endforelse
    </div>
</section>
@endsection
