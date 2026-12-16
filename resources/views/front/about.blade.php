@extends('front.layouts.app')

@php
    $title = __('front.about.title');
    $description = __('front.meta.about_description');
@endphp

@section('content')
<section class="jf-page-hero" aria-labelledby="jf-about-title">
    <div class="jf-container">
        <h1 class="jf-page-hero__title" id="jf-about-title">{{ __('front.about.h1') }}</h1>
        <p class="jf-page-hero__lead">{!! __('front.about.p1', ['name' => '<strong>'.e($siteName).'</strong>']) !!}</p>
    </div>
</section>

<section class="jf-page jf-page--after-hero">
    <div class="jf-container">
        <div class="jf-prose jf-prose--panel">
            <p>{{ __('front.about.p2') }}</p>
            <h2>{{ __('front.about.stack_title') }}</h2>
            <ul class="jf-prose__chips">
                @foreach (__('front.about.stack') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <div class="jf-prose__actions">
                <a class="jf-btn jf-btn--primary" href="{{ route('front.ai') }}">{{ __('front.about.cta_ai') }}</a>
                <a class="jf-btn jf-btn--ghost" href="{{ route('front.docs') }}">{{ __('front.about.cta_docs') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
