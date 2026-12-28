@extends('front.mobile.layouts.app')

@php
    $title = __('front.shop.help');
    $description = __('front.shop.help_lead');
@endphp

@section('content')
<x-m::page :title="$title" :lead="$description">
    <div class="jf-m-stack">
        @foreach (['buy', 'pay', 'order', 'member', 'after'] as $topic)
            <details class="jf-m-fold jf-m-shop-help" @if ($loop->first) open @endif>
                <summary><h2>{{ __('front.shop.help_'.$topic) }}</h2></summary>
                <div class="jf-m-fold__body"><p>{{ __('front.shop.help_'.$topic.'_text') }}</p></div>
            </details>
        @endforeach
    </div>
    @if (! empty($articles) && $articles->isNotEmpty())
        <x-m::section :title="__('front.shop.help_more')">
            <div class="jf-m-list">
                @foreach ($articles as $article)
                    @include('front.mobile.shop.browse.article-item', ['routeName' => 'front.shop.help.show', 'withExcerpt' => false])
                @endforeach
            </div>
        </x-m::section>
    @endif
</x-m::page>
@endsection
