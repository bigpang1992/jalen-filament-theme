@extends('front.layouts.app')

@php
    $title = __('front.shop.seckill');
    $description = __('front.shop.seckill');
@endphp

@section('content')
<section class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.seckill') }}</h1>
    </div>
    @if (($slots ?? collect())->isNotEmpty())
        <nav class="jf-mall-filters" aria-label="{{ __('front.shop.seckill_slot') }}">
            @foreach ($slots as $key => $rows)
                @php
                    $first = $rows->first();
                    $live = $rows->contains(fn ($row) => $row->isLive());
                    $soon = $first?->starts_at?->isFuture();
                @endphp
                <a class="{{ ($slot ?? '') === $key ? 'is-active' : '' }}" href="{{ route('front.shop.seckills', ['slot' => $key]) }}">
                    {{ $first?->starts_at?->format('m-d H:i') }}
                    · {{ $live ? __('front.shop.seckill_live') : ($soon ? __('front.shop.seckill_soon') : __('front.shop.seckill_ended')) }}
                </a>
            @endforeach
        </nav>
    @endif
    <div class="jf-mall-grid">
        @forelse ($seckills as $seckill)
            @if ($seckill->product)
                <div>
                    @include('front.shop.partials-card', ['product' => $seckill->product, 'price' => $seckill->price])
                    <div class="jf-mall-seckill-meta">
                        <p>{{ $seckill->isLive() ? __('front.shop.seckill_live') : ($seckill->starts_at?->isFuture() ? __('front.shop.seckill_soon') : __('front.shop.seckill_ended')) }}</p>
                        <p>{{ $seckill->starts_at?->format('Y-m-d H:i') }} – {{ $seckill->ends_at?->format('Y-m-d H:i') }}</p>
                        <p>{{ __('front.shop.stock') }} {{ $seckill->qty }}</p>
                    </div>
                </div>
            @endif
        @empty
            <div class="jf-mall-empty">
                <p>{{ __('front.shop.empty') }}</p>
            </div>
        @endforelse
    </div>
</section>
@endsection
