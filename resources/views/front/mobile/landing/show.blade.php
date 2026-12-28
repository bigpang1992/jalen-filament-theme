@extends('front.mobile.layouts.app')

@php
    $veOn = \App\Support\FrontVisualEdit::on();
    $mobileTitle = $page->t('title');
    $consultHref = $formEnabled ? '#jf-landing-form' : route('front.cms.contact');
    $galleryItems = array_values(array_filter(array_map(
        static fn (mixed $item): ?array => ($url = \App\Support\LandingMedia::url($item['image'] ?? null)) ? ['url' => $url, 'caption' => $item['caption'] ?? ''] : null,
        $gallery,
    )));
@endphp

@if ($heroImage)
@push('head')
    <link rel="preload" href="{{ $heroImage }}" as="image">
@endpush
@endif

@section('content')
<article class="jf-m-landing {{ $skinClass }}">
    <section class="jf-m-landing-hero">
        @if ($heroImage || $heroVideo)
            <div class="jf-m-landing-hero__media" aria-hidden="true">
                @if ($heroImage)
                    <img src="{{ $heroImage }}" alt="" width="1600" height="900" fetchpriority="high" decoding="async">
                @endif
                @if ($heroVideo)
                    <video autoplay muted loop playsinline poster="{{ $heroImage }}">
                        <source src="{{ $heroVideo }}" type="video/mp4">
                    </video>
                @endif
            </div>
        @endif
        <div class="jf-m-landing-hero__copy">
            @if (! empty($hero['kicker']) || $veOn)
                <p class="jf-m-landing-kicker"{!! \App\Support\FrontVisualEdit::attrs('hero.kicker', '眉题') !!}>{{ $hero['kicker'] ?? '' }}</p>
            @endif
            <h1{!! \App\Support\FrontVisualEdit::attrs('hero.headline', '主标题') !!}>{{ $hero['headline'] ?? $page->t('title') }}</h1>
            @if (! empty($hero['lead']) || $veOn)
                <p class="jf-m-landing-lead"{!! \App\Support\FrontVisualEdit::attrs('hero.lead', '导语') !!}>{{ $hero['lead'] ?? '' }}</p>
            @endif
            <div class="jf-m-stack">
                @if (! empty($hero['cta_primary']) || $veOn)
                    <a class="jf-m-btn jf-m-btn--primary jf-m-btn--block" href="#jf-landing-form"{!! \App\Support\FrontVisualEdit::attrs('hero.cta_primary', '主按钮') !!}>{{ $hero['cta_primary'] ?? '' }}</a>
                @endif
                @if (! empty($hero['cta_secondary']) || $veOn)
                    <a class="jf-m-btn jf-m-btn--block jf-m-landing-ghost" href="#jf-landing-process"{!! \App\Support\FrontVisualEdit::attrs('hero.cta_secondary', '次按钮') !!}>{{ $hero['cta_secondary'] ?? '' }}</a>
                @endif
            </div>
        </div>
    </section>

    <div class="jf-m-page jf-m-landing-body">
        @unless ($formEnabled)
            {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}
        @endunless

        @if ($stats !== [])
            <section class="jf-m-grid" aria-label="{{ __('front.landing.stats') }}">
                @foreach ($stats as $stat)
                    <div class="jf-m-stat">
                        <strong>{{ $stat['value'] ?? '' }}</strong>
                        <span>{{ $stat['label'] ?? '' }}</span>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($features !== [])
            <x-m::section :title="$page->block('features_title') ?: __('front.landing.features')">
                @foreach ($features as $feature)
                    @php $featureImage = \App\Support\LandingMedia::url($feature['image'] ?? null); @endphp
                    <article class="jf-m-landing-feature">
                        @if ($featureImage)
                            <img src="{{ $featureImage }}" alt="" width="640" height="420" loading="lazy" decoding="async">
                        @else
                            <span class="jf-m-landing-num">{{ $loop->iteration }}</span>
                        @endif
                        <div>
                            <h3>{{ $feature['title'] ?? '' }}</h3>
                            <p>{{ $feature['text'] ?? '' }}</p>
                        </div>
                    </article>
                @endforeach
            </x-m::section>
        @endif

        @if ($gallery !== [])
            @php $galleryTitle = $page->block('gallery_title') ?: __('front.landing.gallery'); @endphp
            <x-m::section :title="$galleryTitle">
                <x-m::carousel :label="$galleryTitle">
                    @foreach ($galleryItems as $item)
                        <figure class="jf-m-landing-figure">
                            <img src="{{ $item['url'] }}" alt="{{ $item['caption'] }}" width="800" height="560" loading="lazy" decoding="async">
                            @if (! empty($item['caption']))
                                <figcaption>{{ $item['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </x-m::carousel>
            </x-m::section>
        @endif

        @if ($process !== [])
            <x-m::section id="jf-landing-process" :title="$page->block('process_title') ?: __('front.landing.process')">
                <ol class="jf-m-landing-process">
                    @foreach ($process as $step)
                        <li>
                            <em class="jf-m-landing-num">{{ $loop->iteration }}</em>
                            <div>
                                <strong>{{ $step['title'] ?? '' }}</strong>
                                <p>{{ $step['text'] ?? '' }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-m::section>
        @endif

        @if ($cases !== [])
            @php $casesTitle = $page->block('cases_title') ?: __('front.landing.cases'); @endphp
            <x-m::section :title="$casesTitle">
                <x-m::carousel :label="$casesTitle">
                    @foreach ($cases as $case)
                        @php $caseImage = \App\Support\LandingMedia::url($case['image'] ?? null); @endphp
                        <figure class="jf-m-landing-quote">
                            <blockquote>{{ $case['text'] ?? '' }}</blockquote>
                            <figcaption>
                                @if ($caseImage)
                                    <img src="{{ $caseImage }}" alt="" width="160" height="160" loading="lazy" decoding="async">
                                @endif
                                <span>
                                    <strong>{{ $case['name'] ?? ($case['title'] ?? '') }}</strong>
                                    @if (! empty($case['role']))
                                        <small>{{ $case['role'] }}</small>
                                    @endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </x-m::carousel>
            </x-m::section>
        @endif

        @if ($faq !== [])
            <x-m::section :title="$page->block('faq_title') ?: __('front.landing.faq')">
                @foreach ($faq as $item)
                    <details class="jf-m-fold">
                        <summary>{{ $item['q'] ?? '' }}</summary>
                        <p class="jf-m-fold__body">{{ $item['a'] ?? '' }}</p>
                    </details>
                @endforeach
            </x-m::section>
        @endif

        @if ($formEnabled)
            <section class="jf-m-landing-form" id="jf-landing-form">
                <h2>{{ $form['title'] ?? __('front.landing.form_title') }}</h2>
                @if (! empty($cta['band']))
                    <p class="jf-m-lead">{{ $cta['band'] }}</p>
                @endif
                {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}
                <form class="jf-m-form" method="post" action="{{ route('front.landing.submit', ['slug' => $page->slug]) }}">
                    @csrf
                    <x-m::field :label="__('front.cms.name')">
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name">
                    </x-m::field>
                    <x-m::field :label="__('front.cms.phone')">
                        <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel" inputmode="tel" dir="ltr">
                    </x-m::field>
                    <x-m::field :label="__('front.cms.email')">
                        <input type="email" name="email" value="{{ old('email') }}" maxlength="120" autocomplete="email" inputmode="email" dir="ltr">
                    </x-m::field>
                    <x-m::field :label="__('front.cms.message')">
                        <textarea name="message" rows="4" maxlength="4000">{{ old('message') }}</textarea>
                    </x-m::field>
                    <x-m::button variant="primary" block>{{ $cta['button'] ?? __('front.landing.submit') }}</x-m::button>
                </form>
            </section>
        @endif
    </div>
</article>

@if ($veOn)
    @include('jalen-filament-theme::visual-edit.shell', [
        'saveUrl' => route('front.visual.landing', ['slug' => $page->slug]),
        'title' => '落地页主视觉',
    ])
@endif
@endsection

@section('mobile_actions')
    <a class="jf-m-btn jf-m-btn--primary jf-m-landing-consult {{ $skinClass }}" href="{{ $consultHref }}">
        <x-m::icon name="chat" size="20" />{{ __('front_mobile_content.consult_now') }}
    </a>
@endsection
