@extends('front.layouts.app')

@php
    $hero = is_array($page->block('hero')) ? $page->block('hero') : [];
    $features = is_array($page->block('features')) ? $page->block('features') : [];
    $form = is_array($page->block('form')) ? $page->block('form') : [];
    $cta = is_array($page->block('cta')) ? $page->block('cta') : [];
    $title = $page->t('seo_title') ?: $page->t('title');
    $description = $page->t('seo_description') ?: ($hero['lead'] ?? __('front.meta.default_description'));
    $formEnabled = (bool) ($form['enabled'] ?? true);
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
@endpush

@section('content')
@include('front.cms.partials-flash')

@if ($template)
    @php
        $live = \App\Support\FrontSkin::liveTemplate($template, [
            'brand' => $siteName,
            'kicker' => $hero['kicker'] ?? null,
            'headline' => $hero['headline'] ?? $page->t('title'),
            'lead' => $hero['lead'] ?? null,
            'cta_primary' => $hero['cta_primary'] ?? null,
            'cta_secondary' => $hero['cta_secondary'] ?? null,
            'section_title' => $page->block('features_title') ?: null,
            'blocks' => $features !== [] ? $features : null,
            'cta_band' => $cta['band'] ?? null,
        ]);
    @endphp
    <div class="jf-container jf-skin-live">
        @include('front.templates.previews.shell', [
            'template' => $live,
            'siteName' => $siteName,
            'live' => true,
        ])
    </div>
@else
    <section class="jf-site-hero">
        <div class="jf-container">
            @if (! empty($hero['kicker']))
                <p class="jf-site-kicker">{{ $hero['kicker'] }}</p>
            @endif
            <h1>{{ $hero['headline'] ?? $page->t('title') }}</h1>
            <p class="jf-site-lead">{{ $hero['lead'] ?? '' }}</p>
        </div>
    </section>
    @if ($features !== [])
        <section class="jf-container jf-site-section">
            <div class="jf-site-grid">
                @foreach ($features as $feature)
                    <article class="jf-site-card">
                        <h2>{{ $feature['title'] ?? '' }}</h2>
                        <p>{{ $feature['text'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endif

@if ($formEnabled)
    <section class="jf-container jf-site-section" id="jf-landing-form">
        <h2>{{ $form['title'] ?? __('front.landing.form_title') }}</h2>
        <form class="jf-site-form" method="post" action="{{ route('front.landing.submit', ['slug' => $page->slug]) }}">
            @csrf
            <label>{{ __('front.cms.name') }}
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="80">
            </label>
            <label>{{ __('front.cms.phone') }}
                <input type="text" name="phone" value="{{ old('phone') }}" maxlength="40">
            </label>
            <label>{{ __('front.cms.email') }}
                <input type="email" name="email" value="{{ old('email') }}" maxlength="120">
            </label>
            <label>{{ __('front.cms.message') }}
                <textarea name="message" rows="4" maxlength="4000">{{ old('message') }}</textarea>
            </label>
            @if ($errors->any())
                <p class="jf-site-error">{{ $errors->first() }}</p>
            @endif
            <button class="jf-btn jf-btn--primary" type="submit">{{ $cta['button'] ?? __('front.landing.submit') }}</button>
        </form>
    </section>
@endif
@endsection
