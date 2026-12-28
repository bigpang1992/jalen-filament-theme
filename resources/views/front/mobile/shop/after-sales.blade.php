@extends('front.mobile.layouts.account')

@section('account')
@forelse ($sales as $sale)
    <x-m::card class="jf-m-account-sale">
        <div class="jf-m-between">
            <strong dir="ltr">{{ $sale->number }}</strong>
            <x-m::badge :tone="$sale->status === 'pending' ? 'warn' : 'muted'">{{ $sale->status }}</x-m::badge>
        </div>
        <p class="jf-m-muted">{{ $sale->type }}</p>
        <p>{{ $sale->reason }}</p>
        @if ($sale->return_express_no)
            <p class="jf-m-muted">{{ __('front.shop.return_express') }}: {{ $sale->return_express_company }} <bdi>{{ $sale->return_express_no }}</bdi></p>
        @endif
        @if ($sale->order)
            <div class="jf-m-account-cardfoot">
                <a class="jf-m-link jf-m-account-tap" href="{{ route('front.shop.order', ['number' => $sale->order->number]) }}" dir="ltr">{{ $sale->order->number }}</a>
                @if ($sale->status === 'pending')
                    <form method="post" action="{{ route('front.shop.order.after_sale.cancel', ['number' => $sale->order->number, 'id' => $sale->id]) }}">
                        @csrf
                        <x-m::button size="sm">{{ __('front.shop.after_sale_cancel') }}</x-m::button>
                    </form>
                @endif
            </div>
        @endif
    </x-m::card>
@empty
    <x-m::empty :message="__('front.shop.after_sale_empty')" />
@endforelse
{{ $sales->links('front.mobile.pagination') }}
@endsection
