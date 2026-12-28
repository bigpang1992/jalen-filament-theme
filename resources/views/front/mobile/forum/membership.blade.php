@extends('front.mobile.layouts.app')

@php
    $title = __('front.forum.membership_title');
    $description = __('front.forum.membership_lead');
    $mobileBack = route('front.forum.index');
@endphp

@section('content')
<x-m::page class="jf-m-forum-page" :title="$title" :lead="$description">
    @if ($profile)
        <section class="jf-m-card jf-m-forum-status">
            @if ($active)
                <strong>{{ $active->t('name', $active->name) }}</strong>
                <span class="jf-m-muted">{{ __('front.forum.expires_on', ['date' => $expiresAt?->format('Y-m-d')]) }}</span>
            @else
                <span>{{ __('front.forum.no_membership') }}</span>
            @endif
            @includeIf('front.forum.commerce.membership-notice')
        </section>
    @endif
    @forelse ($plans as $plan)
        @php $current = $active && (int) $active->id === (int) $plan->id; @endphp
        <article class="jf-m-card jf-m-forum-plan{{ $current ? ' is-current' : '' }}">
            <h2>{{ $plan->t('name', $plan->name) }}</h2>
            @if (filled($planDesc = $plan->t('description', '')))<p class="jf-m-muted">{{ $planDesc }}</p>@endif
            <ul class="jf-m-forum-perks">
                <li><x-m::icon name="check" size="16" />{{ __('front.forum.plan_days', ['days' => $plan->duration_days]) }}</li>
                @if ($plan->forumGroup)<li><x-m::icon name="check" size="16" />{{ __('front.forum.plan_group', ['group' => $plan->forumGroup->t('name', $plan->forumGroup->name)]) }}</li>@endif
                @if ($plan->shop_pay_percent < 100)<li><x-m::icon name="check" size="16" />{{ __('front.forum.plan_discount', ['percent' => 100 - $plan->shop_pay_percent]) }}</li>@endif
                @if ($plan->free_paid_threads)<li><x-m::icon name="check" size="16" />{{ __('front.forum.plan_free_threads') }}</li>@endif
            </ul>
            @foreach ($plan->products as $item)
                <form class="jf-m-forum-plan__buy" method="post" action="{{ route('front.shop.cart.add') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $item->id }}">
                    <input type="hidden" name="buy_now" value="1">
                    <x-m::price class="jf-m-price--lg" :value="$item->price" />
                    <x-m::button variant="primary">{{ $current ? __('front.forum.renew') : __('front.forum.join_plan') }}</x-m::button>
                </form>
            @endforeach
        </article>
    @empty
        <x-m::empty :message="__('front.forum.empty')" />
    @endforelse
</x-m::page>
@endsection
