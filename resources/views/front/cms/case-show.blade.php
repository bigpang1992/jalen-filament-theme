@extends('front.layouts.app')

@php
    $title = $case->t('seo_title') ?: $case->t('title');
    $description = $case->t('seo_description') ?: ($case->t('excerpt') ?: __('front.meta.default_description'));
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
<article class="jf-container jf-site-article">
    <p class="jf-site-kicker">{{ $case->t('client') ?: __('front.cms.cases') }}</p>
    <h1>{{ $case->t('title') }}</h1>
    @if ($cover = \App\Support\CmsMedia::url($case->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @endif
    <div class="jf-site-body">{!! $case->t('body') !!}</div>
    <p><a href="{{ route('front.cms.cases') }}">{{ __('front.cms.back_cases') }}</a></p>
</article>
@endsection
