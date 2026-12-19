@extends('front.layouts.app')

@php
    $title = $template['title'];
    $description = $template['summary'];
    $promptId = 'jf-prompt-'.$template['slug'];
@endphp

@push('head')
    <link rel="stylesheet" href="{{ asset('css/front-templates.css') }}">
    @if (($template['slug'] ?? '') === 'official-corp')
        <link rel="stylesheet" href="{{ asset('css/front-corp.css') }}">
    @endif
@endpush

@push('scripts')
    <script
        src="{{ asset('js/front-copy.js') }}"
        defer
        data-copy-ok="{{ __('front.copy.ok') }}"
        data-copy-fail="{{ __('front.copy.fail') }}"
    ></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var panel = document.getElementById('jf-prompt-panel');
        if (!panel) return;
        function openPrompt() {
          panel.open = true;
        }
        if (window.location.hash === '#jf-prompt-panel') openPrompt();
        document.querySelectorAll('a[href="#jf-prompt-panel"]').forEach(function (a) {
          a.addEventListener('click', openPrompt);
        });
      });
    </script>
@endpush

@section('content')
<div class="jf-container jf-tpl-show">
    <div class="jf-tpl-bar">
        <div class="jf-tpl-bar__meta">
            <p class="jf-tpl-bar__eyebrow">{{ $template['industry'] }} · {{ $template['style'] }}</p>
            <h1>{{ $template['title'] }}</h1>
            <p>{{ $template['summary'] }}</p>
        </div>
        <div class="jf-tpl-bar__actions">
            <a class="jf-btn jf-btn--line" href="{{ route('front.templates.index') }}">{{ __('front.templates.all') }}</a>
            <a class="jf-btn jf-btn--line" href="#jf-prompt-panel">{{ __('front.templates.prompt') }}</a>
            <form method="post" action="{{ route('front.templates.apply', ['slug' => $template['slug']]) }}">
                @csrf
                <button type="submit" class="jf-btn jf-btn--solid">
                    {{ ($currentSkin ?? null) === $template['slug'] ? __('front.templates.applied_now') : __('front.templates.apply') }}
                </button>
            </form>
            <button
                type="button"
                class="jf-btn jf-btn--solid"
                data-copy
                data-copy-target="#{{ $promptId }}"
                data-copy-ok="{{ __('front.copy.ok') }}"
                data-copy-fail="{{ __('front.copy.fail') }}"
            >{{ __('front.templates.copy_prompt') }}</button>
        </div>
    </div>

    <p class="jf-tpl-preview-label">{{ __('front.templates.preview_label') }}</p>

    <div class="jf-tpl-browser" aria-label="{{ __('front.templates.browser_label') }}">
        <div class="jf-tpl-browser__chrome">
            <div class="jf-tpl-browser__dots" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            <div class="jf-tpl-browser__url" title="{{ __('front.templates.preview_sample') }}">
                {{ ($template['preview']['brand'] ?? 'demo') }}.example /
            </div>
            <button
                type="button"
                class="jf-tpl-browser__copy"
                data-copy
                data-copy-target="#{{ $promptId }}"
                data-copy-ok="{{ __('front.copy.ok') }}"
                data-copy-fail="{{ __('front.copy.fail') }}"
                title="{{ __('front.templates.copy_prompt') }}"
            >{{ __('front.templates.copy_prompt') }}</button>
        </div>
        <div class="jf-tpl-preview jf-tpl-preview--scroll">
            @include($template['preview_view'] ?? 'front.templates.previews.shell', [
                'template' => $template,
                'siteName' => $siteName,
            ])
        </div>
    </div>

    <details class="jf-tpl-prompt" id="jf-prompt-panel">
        <summary class="jf-tpl-prompt__summary">
            <span>
                <strong id="jf-prompt-title">{{ __('front.templates.prompt_title') }}</strong>
                <em>{{ __('front.templates.prompt_sub') }}</em>
            </span>
            <span class="jf-tpl-prompt__chev" aria-hidden="true"></span>
        </summary>
        <div class="jf-tpl-prompt__body">
            <div class="jf-tpl-prompt__head">
                <p class="jf-tpl-prompt__hint">
                    {!! __('front.templates.prompt_hint', [
                        'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.nav.ai')).'</a>',
                    ]) !!}
                </p>
                <button
                    type="button"
                    class="jf-btn jf-btn--solid"
                    data-copy
                    data-copy-target="#{{ $promptId }}"
                    data-copy-ok="{{ __('front.copy.ok') }}"
                    data-copy-fail="{{ __('front.copy.fail') }}"
                >{{ __('front.templates.copy_once') }}</button>
            </div>
            <label class="jf-skip" for="{{ $promptId }}">{{ __('front.templates.prompt_full') }}</label>
            <textarea id="{{ $promptId }}" readonly rows="16">{{ $prompt }}</textarea>
        </div>
    </details>

    @php
        $footKey = 'front.templates.foot_'.\App\Support\SiteKind::current();
        $foot = __($footKey, [
            'count' => count($templates),
            'list' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.templates.list')).'</a>',
        ]);
        if ($foot === $footKey) {
            $foot = __('front.templates.foot', [
                'count' => count($templates),
                'list' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.templates.list')).'</a>',
            ]);
        }
    @endphp
    <p class="jf-tpl-show__foot">
        {!! $foot !!}
    </p>
</div>
@endsection
