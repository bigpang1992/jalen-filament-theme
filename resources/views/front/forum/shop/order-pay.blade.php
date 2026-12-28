@php
    $payer = \App\Support\ShopMember::user();
    $payChannels = \App\Support\Shop\Payment\PaymentRegistry::availableTo($payer && (int) $payer->id === (int) $order->customer_id);
@endphp
@foreach ($payChannels as $channelName => $payChannel)
    <form method="post" action="{{ route('front.shop.order.pay', ['number' => $order->number]) }}">
        @csrf
        <input type="hidden" name="channel" value="{{ $channelName }}">
        <button class="jf-mall-btn" type="submit">{{ $payChannel->label() }}</button>
    </form>
@endforeach
