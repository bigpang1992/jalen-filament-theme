@extends('front.layouts.app')

@php
    $hero = is_array($page->block('hero')) ? $page->block('hero') : [];
    $features = is_array($page->block('features')) ? $page->block('features') : [];
    $stats = is_array($page->block('stats')) ? $page->block('stats') : [];
    $process = is_array($page->block('process')) ? $page->block('process') : [];
    $cases = is_array($page->block('cases')) ? $page->block('cases') : [];
    $faq = is_array($page->block('faq')) ? $page->block('faq') : [];
    $gallery = is_array($page->block('gallery')) ? $page->block('gallery') : [];
    $form = is_array($page->block('form')) ? $page->block('form') : [];
    $cta = is_array($page->block('cta')) ? $page->block('cta') : [];
    $title = $page->t('seo_title') ?: $page->t('title');
    $description = $page->t('seo_description') ?: ($hero['lead'] ?? __('front.meta.default_description'));
    $formEnabled = (bool) ($form['enabled'] ?? true);
    $heroImage = \App\Support\LandingMedia::url($hero['image'] ?? null);
    $heroVideo = \App\Support\LandingMedia::exists($hero['video'] ?? null) ? \App\Support\LandingMedia::url($hero['video'] ?? null) : null;
    $skinClass = 'jf-land--'.preg_replace('/[^a-z0-9\-]/', '', (string) ($page->skin ?: 'landing-trial'));
    $pageName = (string) ($hero['headline'] ?? $page->t('title'));
    $pageLead = (string) ($description);
    if ($heroImage) {
        $ogImage = $heroImage;
    }
    $jsonLd = $faq !== []
        ? \App\Support\FrontJsonLd::faqPage($pageName, $pageLead, url()->current(), $faq)
        : \App\Support\FrontJsonLd::webPage($pageName, $pageLead, url()->current());
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-landing.css') }}">
    @if ($heroImage)
        <link rel="preload" href="{{ $heroImage }}" as="image">
    @endif
@endpush

@section('content')
@include('front.cms.partials-flash')

<article class="jf-land {{ $skinClass }}">
    <section class="jf-land-hero">
        <div class="jf-land-hero__media" aria-hidden="true">
            @if ($heroImage)
                <img src="{{ $heroImage }}" alt="" width="1600" height="900" decoding="async">
            @endif
            @if ($heroVideo)
                <video class="jf-land-hero__video" autoplay muted loop playsinline poster="{{ $heroImage }}">
                    <source src="{{ $heroVideo }}" type="video/mp4">
                </video>
            @endif
        </div>
        <div class="jf-container jf-land-hero__copy">
            @if (! empty($hero['kicker']) || \App\Support\FrontVisualEdit::on())
                <p class="jf-land-kicker"{!! \App\Support\FrontVisualEdit::attrs('hero.kicker', '眉题') !!}>{{ $hero['kicker'] ?? '' }}</p>
            @endif
            <h1{!! \App\Support\FrontVisualEdit::attrs('hero.headline', '主标题') !!}>{{ $hero['headline'] ?? $page->t('title') }}</h1>
            @if (! empty($hero['lead']) || \App\Support\FrontVisualEdit::on())
                <p class="jf-land-lead"{!! \App\Support\FrontVisualEdit::attrs('hero.lead', '导语') !!}>{{ $hero['lead'] ?? '' }}</p>
            @endif
            <div class="jf-land-actions">
                @if (! empty($hero['cta_primary']) || \App\Support\FrontVisualEdit::on())
                    <a class="jf-btn jf-btn--primary" href="#jf-landing-form"{!! \App\Support\FrontVisualEdit::attrs('hero.cta_primary', '主按钮') !!}>{{ $hero['cta_primary'] ?? '' }}</a>
                @endif
                @if (! empty($hero['cta_secondary']) || \App\Support\FrontVisualEdit::on())
                    <a class="jf-btn jf-btn--ghost" href="#jf-landing-process"{!! \App\Support\FrontVisualEdit::attrs('hero.cta_secondary', '次按钮') !!}>{{ $hero['cta_secondary'] ?? '' }}</a>
                @endif
            </div>
        </div>
    </section>

    @if ($stats !== [])
        <section class="jf-land-stats" aria-label="{{ __('front.landing.stats') }}">
            <div class="jf-container jf-land-stats__grid">
                @foreach ($stats as $stat)
                    <div>
                        <strong>{{ $stat['value'] ?? '' }}</strong>
                        <span>{{ $stat['label'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($features !== [])
        <section class="jf-container jf-land-section">
            <div class="jf-land-section__head">
                <h2>{{ $page->block('features_title') ?: __('front.landing.features') }}</h2>
            </div>
            <div class="jf-land-features">
                @foreach ($features as $feature)
                    @php $featureImage = \App\Support\LandingMedia::url($feature['image'] ?? null); @endphp
                    <article class="jf-land-card">
                        @if ($featureImage)
                            <img src="{{ $featureImage }}" alt="" width="640" height="420" loading="lazy" decoding="async">
                        @endif
                        <h3>{{ $feature['title'] ?? '' }}</h3>
                        <p>{{ $feature['text'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($gallery !== [])
        <section class="jf-container jf-land-section">
            <div class="jf-land-section__head">
                <h2>{{ $page->block('gallery_title') ?: __('front.landing.gallery') }}</h2>
            </div>
            <div class="jf-land-gallery">
                @foreach ($gallery as $item)
                    @php $galleryImage = \App\Support\LandingMedia::url($item['image'] ?? null); @endphp
                    @if ($galleryImage)
                        <figure>
                            <img src="{{ $galleryImage }}" alt="{{ $item['caption'] ?? '' }}" width="800" height="560" loading="lazy" decoding="async">
                            @if (! empty($item['caption']))
                                <figcaption>{{ $item['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if ($process !== [])
        <section class="jf-container jf-land-section" id="jf-landing-process">
            <div class="jf-land-section__head">
                <h2>{{ $page->block('process_title') ?: __('front.landing.process') }}</h2>
            </div>
            <ol class="jf-land-process">
                @foreach ($process as $step)
                    <li>
                        <em>{{ $loop->iteration }}</em>
                        <div>
                            <strong>{{ $step['title'] ?? '' }}</strong>
                            <p>{{ $step['text'] ?? '' }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($cases !== [])
        <section class="jf-container jf-land-section">
            <div class="jf-land-section__head">
                <h2>{{ $page->block('cases_title') ?: __('front.landing.cases') }}</h2>
            </div>
            <div class="jf-land-cases">
                @foreach ($cases as $case)
                    @php $caseImage = \App\Support\LandingMedia::url($case['image'] ?? null); @endphp
                    <figure class="jf-land-quote">
                        @if ($caseImage)
                            <img src="{{ $caseImage }}" alt="" width="160" height="160" loading="lazy" decoding="async">
                        @endif
                        <blockquote>{{ $case['text'] ?? '' }}</blockquote>
                        <figcaption>
                            <strong>{{ $case['name'] ?? ($case['title'] ?? '') }}</strong>
                            @if (! empty($case['role']))
                                <span>{{ $case['role'] }}</span>
                            @endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if ($faq !== [])
        <section class="jf-container jf-land-section">
            <div class="jf-land-section__head">
                <h2>{{ $page->block('faq_title') ?: __('front.landing.faq') }}</h2>
            </div>
            <div class="jf-land-faq">
                @foreach ($faq as $item)
                    <details>
                        <summary>{{ $item['q'] ?? '' }}</summary>
                        <p>{{ $item['a'] ?? '' }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if ($formEnabled)
        <section class="jf-container jf-land-section jf-land-formwrap" id="jf-landing-form">
            <div class="jf-land-formcard">
                <h2>{{ $form['title'] ?? __('front.landing.form_title') }}</h2>
                @if (! empty($cta['band']))
                    <p>{{ $cta['band'] }}</p>
                @endif
                <form class="jf-site-form jf-land-form" method="post" action="{{ route('front.landing.submit', ['slug' => $page->slug]) }}">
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
            </div>
        </section>
    @endif
</article>
@if (\App\Support\FrontVisualEdit::on())
    @include('jalen-filament-theme::visual-edit.shell', [
        'saveUrl' => route('front.visual.landing', ['slug' => $page->slug]),
        'title' => '落地页主视觉',
    ])
@endif
@endsection
