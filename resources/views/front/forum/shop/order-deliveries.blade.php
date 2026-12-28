@if ($order->delivery_type === \App\Support\Shop\ShopDigital::DELIVERY)
    <p>{{ __('front.shop.delivery') }}: {{ __('front.forum.digital_delivery') }}</p>
@endif
@if (\App\Support\AppModules::hasForum() && $order->fulfilled_at && \App\Support\ShopMember::id() && (int) $order->customer_id === (int) \App\Support\ShopMember::id())
    <div class="jf-forum-commerce-deliveries">
        @foreach ($order->digitalDeliveries->whereNull('revoked_at') as $delivery)
            @include('front.forum.partials.delivery', ['delivery' => $delivery])
        @endforeach
    </div>
@endif
