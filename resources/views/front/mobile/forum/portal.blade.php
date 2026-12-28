@extends('front.mobile.layouts.app')

@section('content')
<section class="jf-m-hero jf-m-forum-hero">
    <p class="jf-m-kicker">{{ __('front.forum.skin_industry') }}</p>
    <h1>{{ __('front.forum.portal_headline') }}</h1>
    <p class="jf-m-lead">{{ __('front.forum.portal_lead') }}</p>
    <div class="jf-m-forum-pair">
        <x-m::button class="jf-m-forum-hero__cta" :href="route('front.forum.index')">{{ __('front.forum.enter_forum') }}</x-m::button>
        <x-m::button class="jf-m-forum-hero__alt" :href="route('front.forum.shop')">{{ __('front.forum.enter_shop') }}</x-m::button>
    </div>
</section>

<x-m::page class="jf-m-forum-page">
    @include('front.mobile.forum.partials.sidebar', ['sidebarPart' => 'me'])

    <section class="jf-m-card jf-m-forum-ticker">
        <h2><x-m::icon name="clock" size="18" />{{ __('front.forum.latest') }}</h2>
        <ol aria-label="{{ __('front.forum.latest') }}">
            @forelse ($latest as $row)
                <li><a href="{{ route('front.forum.thread', ['id' => $row->id]) }}">{{ $row->title }}</a></li>
            @empty
                <li class="jf-m-muted">{{ __('front.forum.no_threads') }}</li>
            @endforelse
        </ol>
    </section>

    <x-m::section :title="__('front.forum.hot')" :more="Route::has('front.forum.guide') ? route('front.forum.guide', ['tab' => 'hot']) : route('front.forum.index')" :more-label="__('front.forum.more')">
        @include('front.mobile.forum.partials.threads', ['threads' => $hot, 'withExcerpt' => true])
    </x-m::section>

    @include('front.mobile.forum.partials.boards')

    @if ($products->isNotEmpty())
        <x-m::section :title="__('front.forum.recommended')" :more="route('front.forum.shop')" :more-label="__('front.forum.enter_shop')">
            <x-m::carousel class="jf-m-carousel--half jf-m-forum-products" :label="__('front.forum.recommended')">
                @foreach ($products as $product)
                    @include('front.mobile.forum.partials.product', ['product' => $product])
                @endforeach
            </x-m::carousel>
        </x-m::section>
    @endif

    <section class="jf-m-card jf-m-forum-promo">
        <h2>{{ __('front.forum.membership_title') }}</h2>
        <p>{{ __('front.forum.membership_lead') }}</p>
        <x-m::button variant="primary" block :href="route('front.forum.membership')">{{ __('front.forum.view_plans') }}</x-m::button>
    </section>

    @include('front.mobile.forum.partials.sidebar', ['sidebarPart' => 'community'])
</x-m::page>
@endsection
