<section class="jf-m-card jf-forum-paywall">
    <h2>{{ __('front.forum.locked_title') }}</h2>
    <p>{{ __('front.forum.locked_lead') }}</p>
    <p class="jf-forum-paywall__price">@money($thread->price)</p>
    @if ($thread->paid_unlisted)
        <p class="jf-m-muted">{{ __('front.forum.paid_unlisted') }}</p>
    @elseif ($profile)
        <form method="post" action="{{ route('front.forum.buy', ['id' => $thread->id]) }}">
            @csrf
            <x-m::button variant="primary" block>{{ __('front.forum.buy_unlock') }}</x-m::button>
        </form>
    @else
        <x-m::button variant="primary" block :href="route('front.shop.login')">{{ __('front.forum.login_to_buy') }}</x-m::button>
    @endif
    <a class="jf-m-forum-textlink" href="{{ route('front.forum.membership') }}">{{ __('front.forum.view_plans') }}</a>
</section>
