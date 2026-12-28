@extends('front.layouts.app')

@php
    $title = __('front.forum.membership_title');
    $description = __('front.forum.membership_lead');
@endphp

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <div class="jf-forum-pagehead">
        <div>
            <h1>{{ $title }}</h1>
            <p class="jf-forum-meta">{{ $description }}</p>
        </div>
    </div>
    @if ($profile)
        <section class="jf-forum-panel jf-forum-status">
            @if ($active)
                <strong>{{ $active->t('name', $active->name) }}</strong>
                <span>{{ __('front.forum.expires_on', ['date' => $expiresAt?->format('Y-m-d')]) }}</span>
            @else
                <span>{{ __('front.forum.no_membership') }}</span>
            @endif
            @includeIf('front.forum.commerce.membership-notice')
        </section>
    @endif
    <div class="jf-forum-plans">
        @forelse ($plans as $plan)
            <article class="jf-forum-panel jf-forum-plan">
                <h2>{{ $plan->t('name', $plan->name) }}</h2>
                <p class="jf-forum-meta">{{ $plan->t('description', '') }}</p>
                <ul>
                    <li>{{ __('front.forum.plan_days', ['days' => $plan->duration_days]) }}</li>
                    @if ($plan->forumGroup)<li>{{ __('front.forum.plan_group', ['group' => $plan->forumGroup->t('name', $plan->forumGroup->name)]) }}</li>@endif
                    @if ($plan->shop_pay_percent < 100)<li>{{ __('front.forum.plan_discount', ['percent' => 100 - $plan->shop_pay_percent]) }}</li>@endif
                    @if ($plan->free_paid_threads)<li>{{ __('front.forum.plan_free_threads') }}</li>@endif
                </ul>
                @foreach ($plan->products as $item)
                    <form method="post" action="{{ route('front.shop.cart.add') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $item->id }}">
                        <input type="hidden" name="buy_now" value="1">
                        <p class="jf-forum-plan__price">@money($item->price)</p>
                        <button class="jf-forum-btn" type="submit">{{ $active && (int) $active->id === (int) $plan->id ? __('front.forum.renew') : __('front.forum.join_plan') }}</button>
                    </form>
                @endforeach
            </article>
        @empty
            <section class="jf-forum-panel jf-forum-empty">{{ __('front.forum.empty') }}</section>
        @endforelse
    </div>
</div>
@endsection
