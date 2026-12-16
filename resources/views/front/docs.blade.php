@extends('front.layouts.app')

@php
    $title = __('front.docs.title');
    $description = __('front.meta.docs_description');
@endphp

@section('content')
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1>{{ __('front.docs.h1') }}</h1>
        <p>{{ __('front.docs.intro') }}</p>

        <h2>{{ __('front.docs.s1_title') }}</h2>
        <pre class="jf-code">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
        <p>{{ __('front.docs.s1_note') }}</p>

        <h2>{{ __('front.docs.s2_title') }}</h2>
        <ul>
            <li>{{ __('front.docs.link_home') }} — <a href="{{ route('front.home') }}">/{{ app()->getLocale() }}</a></li>
            <li>{{ __('front.docs.link_templates') }} — <a href="{{ route('front.templates.index') }}">/{{ app()->getLocale() }}/templates</a> {{ __('front.docs.link_templates_note') }}</li>
            <li>{{ __('front.docs.link_ai') }} — <a href="{{ route('front.ai') }}">/{{ app()->getLocale() }}/ai</a> {{ __('front.docs.link_ai_note') }}</li>
            <li>{{ __('front.docs.link_about') }} — <a href="{{ route('front.about') }}">/{{ app()->getLocale() }}/about</a></li>
            <li>{{ __('front.docs.link_admin') }} — <a href="{{ url('/'.$adminPath) }}">/{{ $adminPath }}</a> {{ __('front.docs.link_admin_note') }}</li>
        </ul>

        <h2>{{ __('front.docs.s3_title') }}</h2>
        <ol>
            <li>{{ __('front.docs.s3_1') }}</li>
            <li>{{ __('front.docs.s3_2') }}</li>
            <li>{{ __('front.docs.s3_3') }}</li>
        </ol>

        <h2>{{ __('front.docs.s4_title') }}</h2>
        <p>{!! __('front.docs.s4_p', [
            'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.docs.cta_ai')).'</a>',
        ]) !!}</p>

        <p>
            <a class="jf-btn jf-btn--primary" href="{{ route('front.ai') }}">{{ __('front.docs.cta_ai') }}</a>
            <a class="jf-btn jf-btn--ghost" href="{{ url('/'.$adminPath.'/login') }}">{{ __('front.docs.cta_admin') }}</a>
        </p>
    </div>
</section>
@endsection
