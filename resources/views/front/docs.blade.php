@extends('front.layouts.app')

@php
    $title = __('front.docs.title');
    $description = __('front.meta.docs_description');
@endphp

@section('content')
<section class="jf-page-hero" aria-labelledby="jf-docs-title">
    <div class="jf-container">
        <h1 class="jf-page-hero__title" id="jf-docs-title">{{ __('front.docs.h1') }}</h1>
        <p class="jf-page-hero__lead">{{ __('front.docs.intro') }}</p>
    </div>
</section>

<section class="jf-page jf-page--after-hero">
    <div class="jf-container">
        <div class="jf-prose jf-prose--panel">
            <h2>{{ __('front.docs.s1_title') }}</h2>
            <pre class="jf-code">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
            <p>{{ __('front.docs.s1_note') }}</p>

            <h2>{{ __('front.docs.s2_title') }}</h2>
            <ul class="jf-prose__links">
                <li>
                    <span>{{ __('front.docs.link_home') }}</span>
                    <a href="{{ \App\Support\FrontLocale::homeUrl() }}">/{{ app()->getLocale() }}</a>
                </li>
                <li>
                    <span>{{ __('front.docs.link_templates') }}</span>
                    <a href="{{ route('front.templates.index') }}">/{{ app()->getLocale() }}/templates</a>
                    <em>{{ __('front.docs.link_templates_note') }}</em>
                </li>
                <li>
                    <span>{{ __('front.docs.link_ai') }}</span>
                    <a href="{{ route('front.ai') }}">/{{ app()->getLocale() }}/ai</a>
                    <em>{{ __('front.docs.link_ai_note') }}</em>
                </li>
                <li>
                    <span>{{ __('front.docs.link_about') }}</span>
                    <a href="{{ route('front.about') }}">/{{ app()->getLocale() }}/about</a>
                </li>
                <li>
                    <span>{{ __('front.docs.link_admin') }}</span>
                    <a href="{{ url('/'.$adminPath) }}">/{{ $adminPath }}</a>
                    <em>{{ __('front.docs.link_admin_note') }}</em>
                </li>
            </ul>

            <h2>{{ __('front.docs.s3_title') }}</h2>
            <ol class="jf-prose__steps">
                <li>{{ __('front.docs.s3_1') }}</li>
                <li>{{ __('front.docs.s3_2') }}</li>
                <li>{{ __('front.docs.s3_3') }}</li>
            </ol>

            <h2>{{ __('front.docs.s4_title') }}</h2>
            <p>{!! __('front.docs.s4_p', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.docs.cta_ai')).'</a>',
            ]) !!}</p>

            <div class="jf-prose__actions">
                <a class="jf-btn jf-btn--primary" href="{{ route('front.ai') }}">{{ __('front.docs.cta_ai') }}</a>
                <a class="jf-btn jf-btn--ghost" href="{{ url('/'.$adminPath.'/login') }}">{{ __('front.docs.cta_admin') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
