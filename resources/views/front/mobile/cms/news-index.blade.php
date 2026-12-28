@extends('front.mobile.layouts.app')

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => __('front.cms.news'),
    'bannerCrumbs' => [['label' => __('front.cms.news')]],
    'bannerLead' => __('front.cms.news_lead'),
])

<x-m::page class="jf-m-cms">
    @if (($categories ?? collect())->isNotEmpty())
        <x-m::chips :label="__('front.cms.category')">
            <a class="{{ ($category ?? '') === '' ? 'is-active' : '' }}" href="{{ route('front.cms.news') }}">{{ __('front.cms.all_categories') }}</a>
            @foreach ($categories as $item)
                <a class="{{ ($category ?? '') === $item ? 'is-active' : '' }}" href="{{ route('front.cms.news', ['category' => $item]) }}">{{ $item }}</a>
            @endforeach
        </x-m::chips>
    @endif

    @if ($articles->isEmpty())
        <x-m::empty :message="__('front.cms.empty')" />
    @else
        <div class="jf-m-list">
            @foreach ($articles as $article)
                @include('front.mobile.cms.partials-news', [
                    'newsArticle' => $article,
                    'newsHeading' => 'h2',
                    'newsExcerpt' => true,
                    'newsImage' => \App\Support\OfficialPlaceholder::articleImage($article->cover, $article->slug),
                ])
            @endforeach
        </div>
    @endif
    {{ $articles->links('front.mobile.pagination') }}
</x-m::page>
@endsection
