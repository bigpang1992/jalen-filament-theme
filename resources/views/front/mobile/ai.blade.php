@extends('front.mobile.layouts.app')

@php
    $title = __('front.ai.title');
    $description = __('front.meta.ai_description');
@endphp

@push('scripts')
    @include('front.mobile.templates.partials-copy-script')
@endpush

@section('content')
<section class="jf-m-hero" aria-labelledby="jf-aiwf-title">
    <p class="jf-m-kicker">{{ __('front.ai.kicker') }}</p>
    <h1 id="jf-aiwf-title">{{ __('front.ai.h1') }}</h1>
    <p class="jf-m-lead">{{ __('front.ai.lead') }}</p>
    <div class="jf-m-row">
        <x-m::button variant="primary" :href="route('front.templates.index')">{{ __('front.ai.cta_templates') }}</x-m::button>
        <x-m::button href="#jf-aiwf-examples">{{ __('front.ai.cta_examples') }}</x-m::button>
    </div>
</section>

<x-m::page class="jf-m-starter">
    <x-m::section :title="__('front.ai.steps_title')" :lead="__('front.ai.steps_lead')">
        <ol class="jf-m-starter-steps">
            <li>
                <h3>{{ __('front.ai.step_1_title') }}</h3>
                <p class="jf-m-starter-inline">{!! __('front.ai.step_1_text', [
                    'templates' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.ai.step_1_link')).'</a>',
                ]) !!}</p>
            </li>
            <li>
                <h3>{{ __('front.ai.step_2_title') }}</h3>
                <p>{{ __('front.ai.step_2_text') }}</p>
            </li>
            <li>
                <h3>{{ __('front.ai.step_3_title') }}</h3>
                <p class="jf-m-starter-inline">{!! __('front.ai.step_3_text', [
                    'home' => '<a href="'.e(\App\Support\FrontLocale::homeUrl()).'">'.e(__('front.ai.step_3_home')).'</a>',
                    'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.ai.step_3_admin')).'</a>',
                ]) !!}</p>
            </li>
        </ol>
    </x-m::section>

    <x-m::section :title="__('front.ai.acc_title')" :lead="__('front.ai.acc_lead')">
        <x-m::carousel :label="__('front.ai.acc_title')">
            @foreach ($accelerators as $item)
                <x-m::card class="jf-m-starter-acc">
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['blurb'] }}</p>
                </x-m::card>
            @endforeach
        </x-m::carousel>
        <p class="jf-m-muted jf-m-starter-inline">{!! __('front.ai.acc_foot', [
            'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.ai.acc_docs')).'</a>',
        ]) !!}</p>
    </x-m::section>

    <x-m::section id="jf-aiwf-examples" :title="__('front.ai.ex_title')" :lead="__('front.ai.ex_lead')">
        @foreach ($examples as $example)
            @php $exId = 'jf-ex-'.$example['slug']; @endphp
            <x-m::card class="jf-m-starter-example">
                <h3>{{ $example['title'] }}</h3>
                <p class="jf-m-muted">{{ $example['summary'] }}</p>
                <label class="jf-skip" for="{{ $exId }}">{{ __('front.ai.prompt_label', ['title' => $example['title']]) }}</label>
                <textarea id="{{ $exId }}" class="jf-m-starter-prompt" readonly rows="8">{{ $example['body'] }}</textarea>
                @include('front.mobile.templates.partials-copy', ['target' => $exId, 'label' => __('front.ai.copy'), 'block' => true])
            </x-m::card>
        @endforeach
    </x-m::section>

    <details class="jf-m-fold">
        <summary id="jf-aiwf-src-title">{{ __('front.ai.src_summary') }}</summary>
        <div class="jf-m-fold__body">
            <pre class="jf-m-starter-code" dir="ltr">{{ $sourceMarkdown }}</pre>
        </div>
    </details>

    <x-m::card as="section" class="jf-m-starter-cta">
        <h2>{{ __('front.ai.cta_title') }}</h2>
        <p>{{ __('front.ai.cta_text') }}</p>
        <div class="jf-m-stack">
            <x-m::button variant="primary" block :href="route('front.templates.index')">{{ __('front.ai.cta_browse') }}</x-m::button>
            <x-m::button block :href="url('/'.$adminPath.'/login')">{{ __('front.ai.cta_admin') }}</x-m::button>
        </div>
    </x-m::card>
</x-m::page>
@endsection
