<div class="jf-forum-delivery">
    <p><span class="jf-forum-tag">{{ __('front.forum.kind_'.$delivery->kind) }}</span> <b>{{ $delivery->title }}</b></p>
    @if ($delivery->isFailed())
        <p class="jf-forum-commerce-warn" role="status">{{ __('forum_commerce.delivery_failed_hint') }}</p>
    @elseif ($delivery->kind === \App\Enums\ProductKind::PaidThread->value)
        <a class="jf-forum-link" href="{{ route('front.forum.thread', ['id' => (int) $delivery->content]) }}">{{ __('front.forum.read_now') }}</a>
    @elseif ($delivery->isSealed())
        <form class="jf-forum-commerce-reveal" method="post" action="{{ route('front.forum.commerce.reveal', ['id' => $delivery->id]) }}">
            @csrf
            <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __($delivery->is_code ? 'forum_commerce.reveal_code' : 'forum_commerce.reveal_content') }}</button>
            <span class="jf-forum-meta">{{ __('forum_commerce.reveal_hint') }}</span>
        </form>
    @else
        <pre class="jf-forum-delivery__content">{{ $delivery->content }}</pre>
    @endif
</div>
