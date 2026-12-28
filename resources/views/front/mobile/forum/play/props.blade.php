@extends('front.mobile.layouts.app')

@php
    use App\Enums\Forum\ForumPropAction;
    use App\Support\Forum\Play\Props\PropToken;

    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="__('forum_play.props_lead')">
    @if ($profile)
        <div class="jf-m-card jf-m-between jf-m-forum-wallet">
            <span class="jf-m-muted">{{ __('front.forum.credits') }} <b>{{ $profile->credit }}</b></span>
            <x-m::button variant="soft" :href="route('front.forum.my.props')">{{ __('front.forum.nav_my_props') }}</x-m::button>
        </div>
    @endif

    @forelse ($props as $prop)
        @php ['effect' => $effect, 'maxQty' => $maxQty] = $propOffers[$prop->id]; @endphp
        @continue(! $effect)
        <article class="jf-m-card jf-m-forum-prop">
            <div class="jf-m-between">
                <x-m::badge>{{ $prop->effectType()->label() }}</x-m::badge>
                <strong class="jf-m-forum-prop__price">{{ __('forum_play.credits_n', ['n' => $prop->price]) }}</strong>
            </div>
            <h2>{{ $prop->label() }}</h2>
            @if ($prop->summary() !== '')<p class="jf-m-muted">{{ $prop->summary() }}</p>@endif
            <ul class="jf-m-forum-facts">
                @if ($effect->isTimed())<li>{{ __('forum_play.prop_duration', ['n' => $prop->duration_hours]) }}</li>@endif
                <li>{{ $prop->stock === null ? __('forum_play.stock_unlimited') : __('forum_play.stock_n', ['n' => $prop->stock]) }}</li>
                @if ($prop->daily_limit > 0)<li>{{ __('forum_play.daily_limit_n', ['n' => $prop->daily_limit]) }}</li>@endif
                @if ($prop->min_exp > 0)<li>{{ __('forum_play.min_exp_n', ['n' => $prop->min_exp]) }}</li>@endif
                @if (($owned[$prop->id] ?? 0) > 0)<li>{{ __('forum_play.owned_n', ['n' => $owned[$prop->id]]) }}</li>@endif
            </ul>
            @if ($prop->isSoldOut())
                <span class="jf-m-btn jf-m-btn--block" aria-disabled="true">{{ __('forum_play.sold_out') }}</span>
            @elseif (! $profile)
                <x-m::button block :href="route('front.shop.login')">{{ __('forum_play.login_to_buy') }}</x-m::button>
            @elseif ($profile->exp < $prop->min_exp)
                <span class="jf-m-btn jf-m-btn--block" aria-disabled="true">{{ __('forum_play.min_exp_n', ['n' => $prop->min_exp]) }}</span>
            @else
                <form class="jf-m-forum-buy" method="post" action="{{ route('front.forum.props.buy', ['id' => $prop->id]) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ PropToken::issue((int) $profile->customer_id, ForumPropAction::Buy, (int) $prop->id) }}">
                    <input type="number" inputmode="numeric" name="qty" value="1" min="1" max="{{ $maxQty }}" required aria-label="{{ __('forum_play.qty') }}">
                    <x-m::button variant="primary">{{ __('forum_play.buy') }}</x-m::button>
                </form>
            @endif
        </article>
    @empty
        <x-m::empty :message="__('forum_play.props_empty')" />
    @endforelse
    {{ $props->links('front.mobile.pagination') }}
</x-m::page>
@endsection
