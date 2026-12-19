@extends('front.layouts.app')

@php
    $title = $page->t('seo_title') ?: $page->t('title');
    $description = $page->t('seo_description') ?: ($page->t('excerpt') ?: __('front.meta.default_description'));
    $corpUi = \App\Support\FrontSkin::usesCorpUi();
    $isAbout = $page->kind === 'about' || $page->slug === 'about';
    $isCareers = $page->slug === 'careers';
    $certs = $certs ?? [];
    $timeline = $timeline ?? [];
    $jobs = $jobs ?? [];
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-site.css') }}">
    @if ($corpUi)
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@section('content')
@include('front.cms.partials-banner', [
    'bannerTitle' => $page->t('title'),
    'bannerCrumbs' => [['label' => $page->t('title')]],
])
<article class="jf-container jf-site-article">
    @include('front.cms.partials-flash')
    @unless ($corpUi)
        <h1>{{ $page->t('title') }}</h1>
    @endunless
    @if ($corpUi && $isAbout)
        <p class="jf-corp-kicker">{{ __('front.cms.since') }}</p>
        <p class="jf-corp-claim">{{ __('front.cms.about_claim') }}</p>
    @endif
    @if ($page->t('excerpt'))
        <p class="jf-site-lead">{{ $page->t('excerpt') }}</p>
    @endif
    @if (($stats ?? []) !== [])
        <section class="jf-site-stats jf-site-stats--inline" aria-label="{{ __('front.cms.stats') }}">
            <div class="jf-site-stats__grid">
                @foreach ($stats as $stat)
                    <div>
                        <strong>{{ $stat['value'] }}</strong>
                        <span>{{ $stat['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    @if ($cover = \App\Support\CmsMedia::url($page->cover))
        <img class="jf-site-cover" src="{{ $cover }}" alt="">
    @elseif ($isAbout)
        <img class="jf-site-cover" src="{{ \App\Support\OfficialPlaceholder::about() }}" alt="">
    @endif
    <div class="jf-site-body">{!! $page->t('body') !!}</div>

    @if ($certs !== [])
        <section class="jf-corp-certs" aria-label="{{ __('front.cms.certs') }}">
            <h2>{{ __('front.cms.certs') }}</h2>
            <p>{{ __('front.cms.certs_lead') }}</p>
            <div class="jf-corp-certs__grid">
                @foreach ($certs as $cert)
                    <article>
                        <strong>{{ $cert['code'] }}</strong>
                        <h3>{{ $cert['title'] }}</h3>
                        <p>{{ $cert['note'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($timeline !== [])
        <section class="jf-corp-timeline" aria-label="{{ __('front.cms.timeline') }}">
            <h2>{{ __('front.cms.timeline') }}</h2>
            <ol>
                @foreach ($timeline as $item)
                    <li>
                        <strong>{{ $item['year'] }}</strong>
                        <span>{{ $item['text'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($isCareers)
        <section class="jf-corp-jobs" aria-label="{{ __('front.cms.jobs') }}">
            <h2>{{ __('front.cms.jobs') }}</h2>
            <div class="jf-corp-jobs__grid">
                @foreach ($jobs as $job)
                    <article>
                        <p class="jf-site-kicker">{{ $job['dept'] }} · {{ $job['type'] }}</p>
                        <h3>{{ $job['title'] }}</h3>
                        <p>{{ $job['note'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
        <section class="jf-site-form jf-corp-apply" id="apply">
            <h2>{{ __('front.cms.careers_apply') }}</h2>
            <form method="post" action="{{ route('front.cms.contact.submit') }}">
                @csrf
                <input type="hidden" name="source" value="careers">
                <label>{{ __('front.cms.name') }}
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="80">
                </label>
                <label>{{ __('front.cms.phone') }}
                    <input type="text" name="phone" value="{{ old('phone') }}" maxlength="40">
                </label>
                <label>{{ __('front.cms.email') }}
                    <input type="email" name="email" value="{{ old('email') }}" maxlength="120">
                </label>
                <label>{{ __('front.cms.careers_role') }}
                    <input type="text" name="subject" value="{{ old('subject') }}" maxlength="160">
                </label>
                <label>{{ __('front.cms.message') }}
                    <textarea name="message" rows="5" required maxlength="4000">{{ old('message') }}</textarea>
                </label>
                <button class="jf-btn jf-btn--primary" type="submit">{{ __('front.cms.submit') }}</button>
            </form>
        </section>
    @endif
</article>
@endsection
