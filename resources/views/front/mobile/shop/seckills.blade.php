@extends('front.mobile.layouts.app')

@php
    $title = __('front.shop.seckill');
    $description = __('front.shop.seckill');
    $stateOf = static fn ($row): array => match (true) {
        $row->isLive() => [__('front.shop.seckill_live'), 'err'],
        (bool) $row->starts_at?->isFuture() => [__('front.shop.seckill_soon'), 'warn'],
        default => [__('front.shop.seckill_ended'), 'muted'],
    };
@endphp

@section('content')
<x-m::page :title="$title">
    @if (($slots ?? collect())->isNotEmpty())
        <x-m::chips :label="__('front.shop.seckill_slot')" class="jf-m-shop-slots">
            @foreach ($slots as $key => $rows)
                @php
                    $first = $rows->first();
                    $live = $rows->contains(fn ($row) => $row->isLive());
                    $soon = $first?->starts_at?->isFuture();
                @endphp
                <a class="{{ ($slot ?? '') === $key ? 'is-active' : '' }}" href="{{ route('front.shop.seckills', ['slot' => $key]) }}" @if (($slot ?? '') === $key) aria-current="true" @endif>
                    <bdi dir="ltr">{{ $first?->starts_at?->format('m-d H:i') }}</bdi>
                    <small>{{ $live ? __('front.shop.seckill_live') : ($soon ? __('front.shop.seckill_soon') : __('front.shop.seckill_ended')) }}</small>
                </a>
            @endforeach
        </x-m::chips>
    @endif
    @if ($seckills->isEmpty())
        <x-m::empty :message="__('front.shop.empty')" />
    @else
        <div class="jf-m-grid">
            @foreach ($seckills as $seckill)
                @if ($seckill->product)
                    @php [$stateLabel, $stateTone] = $stateOf($seckill); @endphp
                    <div class="jf-m-shop-seckill">
                        @include('front.mobile.shop.partials-card', ['product' => $seckill->product, 'price' => $seckill->price])
                        <div class="jf-m-shop-seckill__meta">
                            <x-m::badge :tone="$stateTone">{{ $stateLabel }}</x-m::badge>
                            <p><bdi dir="ltr">{{ $seckill->starts_at?->format('Y-m-d H:i') }}</bdi> – <bdi dir="ltr">{{ $seckill->ends_at?->format('Y-m-d H:i') }}</bdi></p>
                            <p>{{ __('front.shop.stock') }} {{ $seckill->qty }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</x-m::page>
@endsection
