@extends('front.layouts.app')

@section('content')
<div class="jf-container jf-forum-page">
    @include('front.forum.partials.flash')
    <section class="jf-forum-hero">
        <div>
            <p class="jf-forum-kicker">{{ __('front.forum.skin_industry') }}</p>
            <h1>{{ __('front.forum.portal_headline') }}</h1>
            <p>{{ __('front.forum.portal_lead') }}</p>
            <div class="jf-forum-actions">
                <a class="jf-forum-btn jf-forum-btn--light" href="{{ route('front.forum.index') }}">{{ __('front.forum.enter_forum') }}</a>
                <a class="jf-forum-btn jf-forum-btn--outline" href="{{ route('front.forum.shop') }}">{{ __('front.forum.enter_shop') }}</a>
            </div>
        </div>
        <ol class="jf-forum-hero__list" aria-label="{{ __('front.forum.latest') }}">
            <li class="jf-forum-hero__label">{{ __('front.forum.latest') }}</li>
            @forelse ($latest as $row)
                <li><a href="{{ route('front.forum.thread', ['id' => $row->id]) }}">{{ $row->title }}</a></li>
            @empty
                <li>{{ __('front.forum.no_threads') }}</li>
            @endforelse
        </ol>
    </section>

    <div class="jf-forum-grid">
        <div class="jf-forum-col">
            <section class="jf-forum-panel">
                <header class="jf-forum-panel__head">
                    <h2>{{ __('front.forum.hot') }}</h2>
                    <a href="{{ Route::has('front.forum.guide') ? route('front.forum.guide', ['tab' => 'hot']) : route('front.forum.index') }}">{{ __('front.forum.more') }}</a>
                </header>
                @include('front.forum.partials.threads', ['threads' => $hot, 'withExcerpt' => true])
            </section>
            @include('front.forum.partials.boards')
        </div>
        <aside class="jf-forum-side">
            @include('front.forum.partials.sidebar')
            <section class="jf-forum-panel jf-forum-promo">
                <h2>{{ __('front.forum.membership_title') }}</h2>
                <p>{{ __('front.forum.membership_lead') }}</p>
                <a class="jf-forum-btn jf-forum-btn--sm" href="{{ route('front.forum.membership') }}">{{ __('front.forum.view_plans') }}</a>
            </section>
        </aside>
    </div>

    @if ($products->isNotEmpty())
        <section class="jf-forum-panel">
            <header class="jf-forum-panel__head">
                <h2>{{ __('front.forum.recommended') }}</h2>
                <a href="{{ route('front.forum.shop') }}">{{ __('front.forum.enter_shop') }}</a>
            </header>
            <div class="jf-forum-products">
                @foreach ($products as $product)
                    @include('front.forum.partials.product', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
