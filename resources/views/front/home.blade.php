@extends('front.layouts.app')

@php
    $title = __('front.home.title');
    $description = __('front.meta.home_description');
@endphp

@section('content')
<section class="jf-hero" aria-labelledby="jf-hero-title">
    <div class="jf-hero__glow" aria-hidden="true"></div>
    <div class="jf-hero__mesh" aria-hidden="true"></div>
    <div class="jf-container jf-hero__grid">
        <div class="jf-hero__copy">
            <p class="jf-hero__signal">{{ __('front.home.kicker') }}</p>
            <h1 class="jf-hero__title" id="jf-hero-title">{{ $siteName }}</h1>
            <p class="jf-hero__lead">{{ __('front.home.lead') }}</p>
            <div class="jf-hero__actions">
                <a class="jf-btn jf-btn--primary" href="{{ route('front.templates.index') }}">{{ __('front.home.cta_templates') }}</a>
                <a class="jf-btn jf-btn--ghost" href="{{ route('front.ai') }}">{{ __('front.home.cta_ai') }}</a>
            </div>
        </div>

        <div class="jf-hero__stage" aria-hidden="true">
            <div class="jf-stage">
                <div class="jf-stage__bar">
                    <span></span><span></span><span></span>
                    <em>{{ __('front.home.stage_label') }}</em>
                </div>
                <div class="jf-stage__body">
                    <aside class="jf-stage__side">
                        <i></i><i></i><i></i><i></i>
                    </aside>
                    <div class="jf-stage__main">
                        <div class="jf-stage__metric">
                            <b></b><b></b><b></b>
                        </div>
                        <div class="jf-stage__table">
                            <span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </div>
            </div>
            <svg class="jf-hero__sketch" viewBox="0 0 280 180" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect x="18" y="28" width="96" height="68" rx="12" stroke="currentColor" stroke-width="1.5"/>
                <rect x="128" y="28" width="72" height="40" rx="10" stroke="currentColor" stroke-width="1.5"/>
                <rect x="128" y="78" width="72" height="48" rx="10" stroke="currentColor" stroke-width="1.5"/>
                <path d="M66 96v36h48" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                <circle cx="210" cy="48" r="10" stroke="currentColor" stroke-width="1.5"/>
                <path d="M210 58v34M198 72h24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                <rect x="188" y="108" width="64" height="36" rx="10" stroke="currentColor" stroke-width="1.5"/>
                <path d="M18 148h244" stroke="currentColor" stroke-width="1.25" stroke-dasharray="4 5" opacity="0.55" stroke-linecap="round"/>
                <circle cx="42" cy="22" r="5" fill="#9A6438"/>
            </svg>
        </div>
    </div>
</section>

<section class="jf-rail" aria-label="{{ __('front.home.keywords_label') }}">
    <div class="jf-container">
        <ul class="jf-stack">
            @foreach (__('front.home.keywords') as $keyword)
                <li>{{ $keyword }}</li>
            @endforeach
        </ul>
    </div>
</section>

<section class="jf-section jf-section--paper" aria-labelledby="jf-cap-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-cap-title">{{ __('front.home.cap_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.home.cap_lead') }}</p>
        </div>

        <div class="jf-caps jf-caps--mosaic">
            <article class="jf-cap jf-cap--featured">
                <h3 class="jf-cap__title">{{ __('front.home.cap_1_title') }}</h3>
                <p class="jf-cap__text">{{ __('front.home.cap_1_text') }}</p>
            </article>
            <article class="jf-cap">
                <h3 class="jf-cap__title">{{ __('front.home.cap_2_title') }}</h3>
                <p class="jf-cap__text">{{ __('front.home.cap_2_text') }}</p>
            </article>
            <article class="jf-cap">
                <h3 class="jf-cap__title">{{ __('front.home.cap_3_title') }}</h3>
                <p class="jf-cap__text">{{ __('front.home.cap_3_text') }}</p>
            </article>
            <article class="jf-cap jf-cap--wide">
                <h3 class="jf-cap__title">{{ __('front.home.cap_4_title') }}</h3>
                <p class="jf-cap__text">{{ __('front.home.cap_4_text') }}</p>
            </article>
        </div>
    </div>
</section>

<section class="jf-section jf-section--ink" aria-labelledby="jf-ai-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-ai-title">{{ __('front.home.ai_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.home.ai_lead') }}</p>
        </div>

        <div class="jf-ai">
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code>{{ __('front.home.ai_1_title') }}</code></h3>
                <p class="jf-ai__text">{{ __('front.home.ai_1_text') }}</p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code>{{ __('front.home.ai_2_title') }}</code></h3>
                <p class="jf-ai__text">{{ __('front.home.ai_2_text') }}</p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code>{{ __('front.home.ai_3_title') }}</code></h3>
                <p class="jf-ai__text">{{ __('front.home.ai_3_text') }}</p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title">{{ __('front.home.ai_4_title') }}</h3>
                <p class="jf-ai__text">{{ __('front.home.ai_4_text') }}</p>
            </article>
        </div>

        <div class="jf-ai__foot">
            <p>
                {!! __('front.home.ai_foot', [
                    'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.home.ai_link')).'</a>',
                    'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.home.docs_link')).'</a>',
                ]) !!}
            </p>
        </div>
    </div>
</section>

<section class="jf-section jf-section--paper" aria-labelledby="jf-flow-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-flow-title">{{ __('front.home.flow_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.home.flow_lead') }}</p>
        </div>

        <div class="jf-split jf-split--flow">
            <pre class="jf-code jf-code--panel">composer install
composer run setup
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8002</pre>
            <div class="jf-split__aside">
                <ol class="jf-steps">
                    <li>
                        <strong>{{ __('front.home.step_1_title') }}</strong>
                        <span>{!! __('front.home.step_1_text', [
                            'home' => '<a href="'.e(\App\Support\FrontLocale::homeUrl()).'">/</a>',
                        ]) !!}</span>
                    </li>
                    <li>
                        <strong>{{ __('front.home.step_2_title') }}</strong>
                        <span>{!! __('front.home.step_2_text', [
                            'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.nav.admin')).'</a>',
                        ]) !!}</span>
                    </li>
                    <li>
                        <strong>{{ __('front.home.step_3_title') }}</strong>
                        <span>{{ __('front.home.step_3_text') }}</span>
                    </li>
                </ol>
                <a class="jf-btn jf-btn--primary" href="{{ route('front.docs') }}">{{ __('front.home.flow_cta') }}</a>
            </div>
        </div>
    </div>
</section>

<section class="jf-section jf-section--bound" aria-labelledby="jf-bound-title">
    <div class="jf-container jf-bound">
        <div class="jf-bound__intro">
            <h2 class="jf-section__title" id="jf-bound-title">{{ __('front.home.bound_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.home.bound_lead') }}</p>
        </div>
        <dl class="jf-bound__grid">
            <div>
                <dt>{{ __('front.home.bound_pkg_title') }}</dt>
                <dd>{{ __('front.home.bound_pkg_text') }}</dd>
            </div>
            <div>
                <dt>{{ __('front.home.bound_app_title') }}</dt>
                <dd>{{ __('front.home.bound_app_text') }}</dd>
            </div>
        </dl>
    </div>
</section>

<section class="jf-cta" aria-labelledby="jf-cta-title">
    <div class="jf-container jf-cta__inner">
        <div class="jf-cta__copy">
            <h2 class="jf-cta__title" id="jf-cta-title">{{ __('front.home.cta_title') }}</h2>
            <p class="jf-cta__text">{{ __('front.home.cta_text') }}</p>
        </div>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="{{ route('front.templates.index') }}">{{ __('front.home.cta_browse') }}</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.ai') }}">{{ __('front.home.cta_ai') }}</a>
        </div>
    </div>
</section>
@endsection
