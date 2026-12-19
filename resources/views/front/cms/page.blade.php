@extends('front.layouts.app')

@php
    $title = $page->t('seo_title') ?: $page->t('title');
    $description = $page->t('seo_description') ?: ($page->t('excerpt') ?: __('front.meta.default_description'));
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
<article class="jf-container jf-site-article">
    @include('front.cms.partials-flash')
    <h1>{{ $page->t('title') }}</h1>
    @if ($page->t('excerpt'))
        <p class="jf-site-lead">{{ $page->t('excerpt') }}</p>
    @endif
    @if ($cover = \App\Support\CmsMedia::url($page->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $page->t('body') !!}</div>
</article>
@endsection
