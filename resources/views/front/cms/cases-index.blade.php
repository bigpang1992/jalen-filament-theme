@extends('front.layouts.app')

@php
    $title = __('front.cms.cases');
    $description = __('front.cms.cases_lead');
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
@endpush

@section('content')
<section class="jf-container jf-site-section">
    <h1>{{ __('front.cms.cases') }}</h1>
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
