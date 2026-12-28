@extends('front.mobile.layouts.app')

@php
    $title = __('front.home.title');
    $description = __('front.meta.home_description');
@endphp

@section('content')
<section class="jf-m-hero jf-m-starter-hero" aria-labelledby="jf-hero-title">
    <p class="jf-m-kicker">{{ __('front.home.kicker') }}</p>
    <h1 id="jf-hero-title">{{ $siteName }}</h1>
    <p class="jf-m-lead">{{ __('front.home.lead') }}</p>
    <div class="jf-m-row">
        <x-m::button variant="primary" :href="route('front.templates.index')">{{ __('front.home.cta_templates') }}</x-m::button>
        <x-m::button :href="route('front.ai')">{{ __('front.home.cta_ai') }}</x-m::button>
    </div>
    <div class="jf-m-starter-stage" aria-hidden="true">
        <em>{{ __('front.home.stage_label') }}</em>
        <div><b></b><b></b><b></b></div>
        <span></span><span></span>
    </div>
</section>

<x-m::page class="jf-m-starter">
    <ul class="jf-m-chips jf-m-starter-rail" aria-label="{{ __('front.home.keywords_label') }}">
        @foreach (__('front.home.keywords') as $keyword)
            <li>{{ $keyword }}</li>
        @endforeach
    </ul>

    <x-m::section :title="__('front.home.cap_title')" :lead="__('front.home.cap_lead')">
        <div class="jf-m-stack">
            @foreach (['grid', 'edit', 'check', 'book'] as $i => $icon)
                <x-m::card class="jf-m-starter-cap">
                    <span class="jf-m-starter-icon"><x-m::icon :name="$icon" size="20" /></span>
                    <div>
                        <h3>{{ __('front.home.cap_'.($i + 1).'_title') }}</h3>
                        <p>{{ __('front.home.cap_'.($i + 1).'_text') }}</p>
                    </div>
                </x-m::card>
            @endforeach
        </div>
    </x-m::section>

    <x-m::section class="jf-m-starter-dark" :title="__('front.home.ai_title')" :lead="__('front.home.ai_lead')">
        <x-m::carousel :label="__('front.home.ai_title')">
            @foreach (range(1, 4) as $n)
                <article class="jf-m-starter-ai">
                    <h3>
                        @if ($n < 4)
                            <code dir="ltr">{{ __('front.home.ai_'.$n.'_title') }}</code>
                        @else
                            {{ __('front.home.ai_'.$n.'_title') }}
                        @endif
                    </h3>
                    <p>{{ __('front.home.ai_'.$n.'_text') }}</p>
                </article>
            @endforeach
        </x-m::carousel>
        <p class="jf-m-starter-inline">
            {!! __('front.home.ai_foot', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.home.ai_link')).'</a>',
                'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.home.docs_link')).'</a>',
            ]) !!}
        </p>
    </x-m::section>

    <x-m::section :title="__('front.home.flow_title')" :lead="__('front.home.flow_lead')">
        <ol class="jf-m-starter-steps">
            <li>
                <strong>{{ __('front.home.step_1_title') }}</strong>
                <span class="jf-m-starter-inline">{!! __('front.home.step_1_text', [
                    'home' => '<a href="'.e(\App\Support\FrontLocale::homeUrl()).'">/</a>',
                ]) !!}</span>
            </li>
            <li>
                <strong>{{ __('front.home.step_2_title') }}</strong>
                <span class="jf-m-starter-inline">{!! __('front.home.step_2_text', [
                    'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.nav.admin')).'</a>',
                ]) !!}</span>
            </li>
            <li>
                <strong>{{ __('front.home.step_3_title') }}</strong>
                <span>{{ __('front.home.step_3_text') }}</span>
            </li>
        </ol>
        <pre class="jf-m-starter-code" dir="ltr">composer install
composer run setup
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8002</pre>
        <x-m::button variant="primary" block :href="route('front.docs')">{{ __('front.home.flow_cta') }}</x-m::button>
    </x-m::section>

    <x-m::section :title="__('front.home.bound_title')" :lead="__('front.home.bound_lead')">
        <dl class="jf-m-stack jf-m-starter-bound">
            @foreach (['pkg', 'app'] as $bound)
                <x-m::card as="div">
                    <dt>{{ __('front.home.bound_'.$bound.'_title') }}</dt>
                    <dd>{{ __('front.home.bound_'.$bound.'_text') }}</dd>
                </x-m::card>
            @endforeach
        </dl>
    </x-m::section>

    <x-m::card as="section" class="jf-m-starter-cta">
        <h2>{{ __('front.home.cta_title') }}</h2>
        <p>{{ __('front.home.cta_text') }}</p>
        <div class="jf-m-stack">
            <x-m::button variant="primary" block :href="route('front.templates.index')">{{ __('front.home.cta_browse') }}</x-m::button>
            <x-m::button block :href="route('front.ai')">{{ __('front.home.cta_ai') }}</x-m::button>
        </div>
    </x-m::card>
</x-m::page>
@endsection
