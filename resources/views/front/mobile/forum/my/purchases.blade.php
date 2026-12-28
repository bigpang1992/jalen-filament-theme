@extends('front.mobile.layouts.account')

@section('account')
@forelse ($deliveries as $delivery)
    <x-m::card class="jf-m-account-purchase">
        @include('front.forum.partials.delivery', ['delivery' => $delivery])
        @if ($delivery->order)
            <div class="jf-m-account-cardfoot">
                <span class="jf-m-muted">{{ __('front.shop.order_no') }}</span>
                <a class="jf-m-link jf-m-account-tap" href="{{ route('front.shop.order', ['number' => $delivery->order->number]) }}" dir="ltr">{{ $delivery->order->number }}</a>
            </div>
        @endif
    </x-m::card>
@empty
    <x-m::empty :message="__('front.forum.empty')" />
@endforelse
{{ $deliveries->links('front.mobile.pagination') }}
@endsection
