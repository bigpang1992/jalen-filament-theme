@if ($active && \App\Support\Forum\ForumMemberships::isExpiringSoon($expiresAt))
    @php $renewProduct = $plans->firstWhere('id', $active->id)?->products->first(); @endphp
    <div class="jf-forum-commerce-notice" role="status">
        <span>{{ __('forum_commerce.membership_expiring', ['date' => $expiresAt->format('Y-m-d H:i')]) }}</span>
        @if ($renewProduct)
            <form method="post" action="{{ route('front.shop.cart.add') }}">
                @csrf
                <input type="hidden" name="product_id" value="{{ $renewProduct->id }}">
                <input type="hidden" name="buy_now" value="1">
                <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('forum_commerce.renew_now') }} · @money($renewProduct->price)</button>
            </form>
        @endif
    </div>
@endif
