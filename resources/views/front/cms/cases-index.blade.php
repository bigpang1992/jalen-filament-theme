@extends('front.layouts.app')

@php
    $title = __('front.cms.cases');
    $description = __('front.cms.cases_lead');
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => __('front.cms.cases'),
    'bannerCrumbs' => [['label' => __('front.cms.cases')]],
])
<section class="jf-container jf-site-section">
    @unless ($corpUi)
        <h1>{{ __('front.cms.cases') }}</h1>
    @endunless
    <p class="jf-site-lead">{{ __('front.cms.cases_lead') }}</p>
    <div class="jf-site-grid">
        @forelse ($cases as $case)
            <a class="jf-site-card" href="{{ route('front.cms.cases.show', ['slug' => $case->slug]) }}">
                @if ($cover = \App\Support\CmsMedia::url($case->cover))
                    <img src="{{ $cover }}" alt="">
                @endif
                <h2>{{ $case->t('title') }}</h2>
                <p>{{ $case->t('excerpt') }}</p>
            </a>
        @empty
            <p>{{ __('front.cms.empty') }}</p>
        @endforelse
    </div>
    <div class="jf-site-pager">{{ $cases->links() }}</div>
</section>
@endsection
