<section class="jf-forum-discussions">
    <div class="jf-mall-floor__head">
        <h2>{{ __('front.forum.discussions') }}</h2>
        <a class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" href="{{ route('front.forum.create', ['product' => $product->id]) }}">{{ __('front.forum.discuss_product') }}</a>
    </div>
    @include('front.forum.partials.threads', ['threads' => $discussions ?? collect(), 'withExcerpt' => true])
</section>
