@extends('front.mobile.layouts.app')

@php
    use App\Support\ShopCatalog;

    $cover = \App\Support\ShopPlaceholder::article($article->slug);
    $mobileBack = match ($article->kind) {
        'news' => route('front.cms.news'),
        'help' => route('front.shop.help'),
        default => null,
    };
@endphp

@section('content')
<x-m::page :title="$title" :lead="$article->excerpt ? ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) : null">
    <x-m::card class="jf-m-shop-article">
        @if ($cover)
            <img class="jf-m-media" src="{{ $cover }}" alt="" fetchpriority="high" decoding="async">
        @endif
        <x-m::rich-text :html="ShopCatalog::articleField($article->slug, 'body', $article->body)" />
    </x-m::card>
</x-m::page>
@endsection
