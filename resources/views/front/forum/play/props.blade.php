@extends('front.layouts.app')

@php
    use App\Enums\Forum\ForumPropAction;
    use App\Support\Forum\Play\Props\PropToken;
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">{{ __('forum_play.props_lead') }}</p>
        </div>
        @if ($profile)
            <div class="jf-forum-inline">
                <span class="jf-forum-meta">{{ __('front.forum.credits') }} <b>{{ $profile->credit }}</b></span>
                <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.forum.my.props') }}">{{ __('front.forum.nav_my_props') }}</a>
            </div>
        @endif
    </div>
    <div class="jf-forum-play-grid">
        @forelse ($props as $prop)
            @php
                ['effect' => $effect, 'maxQty' => $maxQty] = $propOffers[$prop->id];
            @endphp
            @continue(! $effect)
            <article class="jf-forum-panel jf-forum-play-card">
                <span class="jf-forum-tag jf-forum-tag--type">{{ $prop->effectType()->label() }}</span>
                <h2>{{ $prop->label() }}</h2>
                @if ($prop->summary() !== '')<p class="jf-forum-meta">{{ $prop->summary() }}</p>@endif
                <p class="jf-forum-play-price">{{ __('forum_play.credits_n', ['n' => $prop->price]) }}</p>
                <ul class="jf-forum-play-facts">
                    @if ($effect->isTimed())<li>{{ __('forum_play.prop_duration', ['n' => $prop->duration_hours]) }}</li>@endif
                    <li>{{ $prop->stock === null ? __('forum_play.stock_unlimited') : __('forum_play.stock_n', ['n' => $prop->stock]) }}</li>
                    @if ($prop->daily_limit > 0)<li>{{ __('forum_play.daily_limit_n', ['n' => $prop->daily_limit]) }}</li>@endif
                    @if ($prop->min_exp > 0)<li>{{ __('forum_play.min_exp_n', ['n' => $prop->min_exp]) }}</li>@endif
                    @if (($owned[$prop->id] ?? 0) > 0)<li>{{ __('forum_play.owned_n', ['n' => $owned[$prop->id]]) }}</li>@endif
                </ul>
                @if ($prop->isSoldOut())
                    <span class="jf-forum-btn jf-forum-btn--ghost is-disabled">{{ __('forum_play.sold_out') }}</span>
                @elseif (! $profile)
                    <a class="jf-forum-btn jf-forum-btn--ghost" href="{{ route('front.shop.login') }}">{{ __('forum_play.login_to_buy') }}</a>
                @elseif ($profile->exp < $prop->min_exp)
                    <span class="jf-forum-btn jf-forum-btn--ghost is-disabled">{{ __('forum_play.min_exp_n', ['n' => $prop->min_exp]) }}</span>
                @else
                    <form class="jf-forum-form jf-forum-play-inline" method="post" action="{{ route('front.forum.props.buy', ['id' => $prop->id]) }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ PropToken::issue((int) $profile->customer_id, ForumPropAction::Buy, (int) $prop->id) }}">
                        <input type="number" name="qty" value="1" min="1" max="{{ $maxQty }}" required aria-label="{{ __('forum_play.qty') }}">
                        <button class="jf-forum-btn" type="submit">{{ __('forum_play.buy') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="jf-forum-panel jf-forum-empty jf-forum-play-grid__empty">{{ __('forum_play.props_empty') }}</p>
        @endforelse
    </div>
    <div class="jf-forum-pager">{{ $props->links() }}</div>
</div>
@endsection
