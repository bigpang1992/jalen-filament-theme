@extends('front.mobile.layouts.app')

@php
    $title = __('front.docs.title');
    $description = __('front.meta.docs_description');
    $locale = app()->getLocale();
    $links = [
        ['home', \App\Support\FrontLocale::homeUrl(), '/'.$locale, null],
        ['templates', route('front.templates.index'), '/'.$locale.'/templates', 'link_templates_note'],
        ['ai', route('front.ai'), '/'.$locale.'/ai', 'link_ai_note'],
        ['about', route('front.about'), '/'.$locale.'/about', null],
        ['admin', url('/'.$adminPath), '/'.$adminPath, 'link_admin_note'],
    ];
@endphp

@section('content')
<section class="jf-m-hero" aria-labelledby="jf-docs-title">
    <h1 id="jf-docs-title">{{ __('front.docs.h1') }}</h1>
    <p class="jf-m-lead">{{ __('front.docs.intro') }}</p>
</section>

<x-m::page class="jf-m-starter">
    <x-m::section :title="__('front.docs.s1_title')">
        <pre class="jf-m-starter-code" dir="ltr">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
        <p class="jf-m-muted">{{ __('front.docs.s1_note') }}</p>
    </x-m::section>

    <x-m::section :title="__('front.docs.s2_title')">
        <div class="jf-m-list">
            @foreach ($links as [$key, $href, $path, $note])
                <x-m::list-item :href="$href" :title="__('front.docs.link_'.$key)" :meta="$note ? __('front.docs.'.$note) : null">
                    <code class="jf-m-starter-path" dir="ltr">{{ $path }}</code>
                </x-m::list-item>
            @endforeach
        </div>
    </x-m::section>

    <x-m::section :title="__('front.docs.s3_title')">
        <ol class="jf-m-starter-steps">
            @foreach (range(1, 3) as $n)
                <li><span>{{ __('front.docs.s3_'.$n) }}</span></li>
            @endforeach
        </ol>
    </x-m::section>

    <x-m::card as="section" class="jf-m-starter-cta">
        <h2>{{ __('front.docs.s4_title') }}</h2>
        <p class="jf-m-starter-inline">{!! __('front.docs.s4_p', [
            'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.docs.cta_ai')).'</a>',
        ]) !!}</p>
        <div class="jf-m-stack">
            <x-m::button variant="primary" block :href="route('front.ai')">{{ __('front.docs.cta_ai') }}</x-m::button>
            <x-m::button block :href="url('/'.$adminPath.'/login')">{{ __('front.docs.cta_admin') }}</x-m::button>
        </div>
    </x-m::card>
</x-m::page>
@endsection
