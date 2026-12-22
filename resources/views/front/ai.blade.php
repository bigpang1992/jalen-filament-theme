@extends('front.layouts.app')

@php
    $title = __('front.ai.title');
    $description = __('front.meta.ai_description');
@endphp

@push('scripts')
    <script
        src="{{ asset('js/front-copy.js') }}"
        defer
        data-copy-ok="{{ __('front.copy.ok') }}"
        data-copy-fail="{{ __('front.copy.fail') }}"
    ></script>
@endpush

@section('content')
<section class="jf-aiwf-hero" aria-labelledby="jf-aiwf-title">
    <div class="jf-container">
        <p class="jf-aiwf-hero__kicker">{{ __('front.ai.kicker') }}</p>
        <h1 class="jf-aiwf-hero__title" id="jf-aiwf-title">{{ __('front.ai.h1') }}</h1>
        <p class="jf-aiwf-hero__lead">{{ __('front.ai.lead') }}</p>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="{{ route('front.templates.index') }}">{{ __('front.ai.cta_templates') }}</a>
            <a class="jf-btn jf-btn--ghost" href="#jf-aiwf-examples">{{ __('front.ai.cta_examples') }}</a>
        </div>
    </div>
</section>

<section class="jf-section jf-section--ink" aria-labelledby="jf-aiwf-steps-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-aiwf-steps-title">{{ __('front.ai.steps_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.ai.steps_lead') }}</p>
        </div>

        <ol class="jf-aiwf-steps">
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">1</span>
                <div>
                    <h3 class="jf-aiwf-step__title">{{ __('front.ai.step_1_title') }}</h3>
                    <p class="jf-aiwf-step__text">
                        {!! __('front.ai.step_1_text', [
                            'templates' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.ai.step_1_link')).'</a>',
                        ]) !!}
                    </p>
                </div>
            </li>
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">2</span>
                <div>
                    <h3 class="jf-aiwf-step__title">{{ __('front.ai.step_2_title') }}</h3>
                    <p class="jf-aiwf-step__text">{{ __('front.ai.step_2_text') }}</p>
                </div>
            </li>
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">3</span>
                <div>
                    <h3 class="jf-aiwf-step__title">{{ __('front.ai.step_3_title') }}</h3>
                    <p class="jf-aiwf-step__text">
                        {!! __('front.ai.step_3_text', [
                            'home' => '<a href="'.e(\App\Support\FrontLocale::homeUrl()).'">'.e(__('front.ai.step_3_home')).'</a>',
                            'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.ai.step_3_admin')).'</a>',
                        ]) !!}
                    </p>
                </div>
            </li>
        </ol>
    </div>
</section>

<section class="jf-section jf-section--muted" aria-labelledby="jf-aiwf-acc-title">
    <div class="jf-container">
        <div class="jf-section__head">
            <h2 class="jf-section__title" id="jf-aiwf-acc-title">{{ __('front.ai.acc_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.ai.acc_lead') }}</p>
        </div>
        <div class="jf-aiwf-acc">
            @foreach ($accelerators as $item)
                <article class="jf-aiwf-acc__card">
                    <h3 class="jf-aiwf-acc__title">{{ $item['title'] }}</h3>
                    <p class="jf-aiwf-acc__text">{{ $item['blurb'] }}</p>
                </article>
            @endforeach
        </div>
        <p class="jf-aiwf-acc__foot">
            {!! __('front.ai.acc_foot', [
                'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.ai.acc_docs')).'</a>',
            ]) !!}
        </p>
    </div>
</section>

<section class="jf-section jf-section--ink" id="jf-aiwf-examples" aria-labelledby="jf-aiwf-ex-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-aiwf-ex-title">{{ __('front.ai.ex_title') }}</h2>
            <p class="jf-section__lead">{{ __('front.ai.ex_lead') }}</p>
        </div>

        <div class="jf-aiwf-ex">
            @foreach ($examples as $example)
                @php $exId = 'jf-ex-'.$example['slug']; @endphp
                <article class="jf-aiwf-ex__card">
                    <div class="jf-aiwf-ex__head">
                        <div>
                            <h3 class="jf-aiwf-ex__title">{{ $example['title'] }}</h3>
                            <p class="jf-aiwf-ex__summary">{{ $example['summary'] }}</p>
                        </div>
                        <button
                            type="button"
                            class="jf-btn jf-btn--primary"
                            data-copy
                            data-copy-target="#{{ $exId }}"
                            data-copy-ok="{{ __('front.copy.ok') }}"
                            data-copy-fail="{{ __('front.copy.fail') }}"
                        >{{ __('front.ai.copy') }}</button>
                    </div>
                    <label class="jf-skip" for="{{ $exId }}">{{ __('front.ai.prompt_label', ['title' => $example['title']]) }}</label>
                    <textarea id="{{ $exId }}" class="jf-aiwf-ex__ta" readonly rows="10">{{ $example['body'] }}</textarea>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="jf-section jf-section--ink jf-section--tight" aria-labelledby="jf-aiwf-src-title">
    <div class="jf-container">
        <details class="jf-aiwf-src">
            <summary id="jf-aiwf-src-title">{{ __('front.ai.src_summary') }}</summary>
            <pre class="jf-code jf-aiwf-src__pre">{{ $sourceMarkdown }}</pre>
        </details>
    </div>
</section>

<section class="jf-cta" aria-labelledby="jf-aiwf-cta-title">
    <div class="jf-container jf-cta__inner">
        <div class="jf-cta__copy">
            <h2 class="jf-cta__title" id="jf-aiwf-cta-title">{{ __('front.ai.cta_title') }}</h2>
            <p class="jf-cta__text">{{ __('front.ai.cta_text') }}</p>
        </div>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="{{ route('front.templates.index') }}">{{ __('front.ai.cta_browse') }}</a>
            <a class="jf-btn jf-btn--ghost" href="{{ url('/'.$adminPath.'/login') }}">{{ __('front.ai.cta_admin') }}</a>
        </div>
    </div>
</section>
@endsection
