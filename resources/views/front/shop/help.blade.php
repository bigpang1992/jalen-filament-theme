@extends('front.layouts.app')

@php
    $title = __('front.shop.help');
    $description = __('front.shop.help_lead');
@endphp

@section('content')
<section class="jf-container jf-mall-page jf-mall-help">
    <div class="jf-mall-pagehead">
        <h1>{{ __('front.shop.help') }}</h1>
    </div>
    <p class="jf-mall-muted">{{ __('front.shop.help_lead') }}</p>
    <article>
        <h2>{{ __('front.shop.help_buy') }}</h2>
        <p>{{ __('front.shop.help_buy_text') }}</p>
    </article>
    <article>
        <h2>{{ __('front.shop.help_pay') }}</h2>
        <p>{{ __('front.shop.help_pay_text') }}</p>
    </article>
    <article>
        <h2>{{ __('front.shop.help_order') }}</h2>
        <p>{{ __('front.shop.help_order_text') }}</p>
    </article>
    <article>
        <h2>{{ __('front.shop.help_member') }}</h2>
        <p>{{ __('front.shop.help_member_text') }}</p>
    </article>
    <article>
        <h2>{{ __('front.shop.help_after') }}</h2>
        <p>{{ __('front.shop.help_after_text') }}</p>
    </article>
    @if (! empty($articles) && $articles->isNotEmpty())
        <h2>{{ __('front.shop.help_more') }}</h2>
        <ul class="jf-mall-news">
            @foreach ($articles as $article)
                <li>
                    @if ($cover = \App\Support\ShopPlaceholder::article($article->slug))
                        <a href="{{ route('front.shop.help.show', ['slug' => $article->slug]) }}"><img src="{{ $cover }}" alt="" loading="lazy" decoding="async"></a>
                    @endif
                    <a href="{{ route('front.shop.help.show', ['slug' => $article->slug]) }}">{{ \App\Support\ShopCatalog::articleField($article->slug, 'title', $article->title) }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
