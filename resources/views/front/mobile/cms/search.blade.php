@extends('front.mobile.layouts.app')

@php
    $hits = array_filter(
        array_keys($groups),
        static fn (string $key): bool => ($results[$key] ?? collect())->isNotEmpty(),
    );
@endphp

@section('content')
@include('front.mobile.cms.partials-banner', [
    'bannerTitle' => __('front.cms.search'),
    'bannerCrumbs' => [['label' => __('front.cms.search')]],
    'bannerLead' => __('front.cms.search_lead'),
])

<x-m::page class="jf-m-cms">
    <form class="jf-m-searchbar jf-m-cms-search" method="get" action="{{ route('front.cms.search') }}" role="search">
        <label class="jf-skip" for="jf-search-q">{{ __('front.cms.search') }}</label>
        <input id="jf-search-q" type="search" name="q" value="{{ $term }}" maxlength="80" enterkeyhint="search" placeholder="{{ __('front.cms.search_placeholder') }}">
        <button type="submit">{{ __('front.cms.search_submit') }}</button>
    </form>

    @if ($term === '')
        <x-m::empty :message="__('front.cms.search_empty_query')" />
    @elseif ($hits === [])
        <x-m::empty :message="__('front.cms.search_none')" />
    @else
        @if (count($hits) > 1)
            <x-m::chips :label="__('front_mobile_content.search_groups')">
                @foreach ($hits as $key)
                    <a href="#jf-m-search-{{ $key }}">{{ $groups[$key] }} ({{ $results[$key]->count() }})</a>
                @endforeach
            </x-m::chips>
        @endif
        @foreach ($hits as $key)
            <x-m::section id="jf-m-search-{{ $key }}" :title="$groups[$key]">
                <div class="jf-m-list">
                    @foreach ($results[$key] as $row)
                        <a class="jf-m-cms-news" href="{{ \App\Support\FrontPage\ContentCmsPages::searchUrl($key, $row) }}">
                            <div class="jf-m-cms-news__body">
                                <h3>{{ $row->t('title') }}</h3>
                                <p class="jf-m-cms-clamp">{{ $row->t('excerpt') }}</p>
                            </div>
                            <x-m::icon name="next" size="18" class="jf-m-item__go" />
                        </a>
                    @endforeach
                </div>
            </x-m::section>
        @endforeach
    @endif
</x-m::page>
@endsection
