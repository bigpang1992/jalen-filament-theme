@if ($profile && $thread->isPaid() && $thread->isOwnedBy((int) $profile->customer_id))
    <div class="jf-forum-actions jf-forum-commerce-manage">
        @if (\App\Support\Forum\ForumPaidThreads::isAdminUnlisted($thread))
            <span class="jf-forum-tag jf-forum-tag--warn">{{ __('forum_commerce.admin_unlisted') }}</span>
        @else
            @if ($thread->paid_unlisted)
                <span class="jf-forum-tag jf-forum-tag--warn">{{ __('forum_commerce.unlisted') }}</span>
            @endif
            <form method="post" action="{{ route('front.forum.commerce.listing', ['id' => $thread->id]) }}">
                @csrf
                <input type="hidden" name="listed" value="{{ $thread->paid_unlisted ? 1 : 0 }}">
                <button class="jf-forum-btn jf-forum-btn--sm jf-forum-btn--ghost" type="submit">{{ __($thread->paid_unlisted ? 'forum_commerce.relist' : 'forum_commerce.unlist') }}</button>
            </form>
            <form class="jf-forum-inline" method="post" action="{{ route('front.forum.commerce.reprice', ['id' => $thread->id]) }}">
                @csrf
                <label>{{ __('forum_commerce.price') }}
                    <input type="number" name="price" step="0.01" min="0.01" max="{{ \App\Support\Forum\ForumPaidThreads::maxPrice() }}" value="{{ old('price', number_format((float) $thread->price, 2, '.', '')) }}" required>
                </label>
                <button class="jf-forum-btn jf-forum-btn--sm" type="submit">{{ __('forum_commerce.reprice') }}</button>
            </form>
        @endif
        <a class="jf-forum-link" href="{{ route('front.forum.my.earnings') }}">{{ __('forum_commerce.earnings') }}</a>
    </div>
@endif
