@extends('front.mobile.layouts.app')

@php
    $mobileBack = route('front.templates.index');
    $previewView = \App\Support\Mobile\FrontView::partial($template['preview_view'] ?? 'front.templates.previews.shell');
@endphp

@push('scripts')
    @include('front.mobile.templates.partials-copy-script')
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
<x-m::page class="jf-m-starter" :kicker="$template['industry'].' · '.$template['style']" :title="$template['title']" :lead="$template['summary']">
    <div class="jf-m-row">
        <x-m::button :href="route('front.templates.index')">{{ __('front.templates.all') }}</x-m::button>
        <x-m::button variant="soft" href="#jf-prompt-panel">{{ __('front.templates.prompt') }}</x-m::button>
    </div>

    <x-m::section :title="__('front.templates.preview_label')">
        <div class="jf-m-starter-phone" role="region" aria-label="{{ __('front.templates.browser_label') }}">
            <div class="jf-m-starter-phone__bar">
                <span dir="ltr" title="{{ __('front.templates.preview_sample') }}">{{ ($template['preview']['brand'] ?? 'demo') }}.example /</span>
                @include('front.mobile.templates.partials-copy', ['target' => $promptId, 'label' => __('front.templates.copy_prompt'), 'variant' => 'soft', 'hint' => __('front.templates.copy_prompt')])
            </div>
            <div class="jf-m-starter-phone__screen">
                @include($previewView, ['template' => $template, 'siteName' => $siteName])
            </div>
        </div>
    </x-m::section>

    <details class="jf-m-fold" id="jf-prompt-panel">
        <summary>
            <span class="jf-m-starter-summary">
                <strong id="jf-prompt-title">{{ __('front.templates.prompt_title') }}</strong>
                <small class="jf-m-hint">{{ __('front.templates.prompt_sub') }}</small>
            </span>
        </summary>
        <div class="jf-m-fold__body jf-m-stack">
            <p class="jf-m-muted jf-m-starter-inline">{!! __('front.templates.prompt_hint', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.nav.ai')).'</a>',
            ]) !!}</p>
            <label class="jf-skip" for="{{ $promptId }}">{{ __('front.templates.prompt_full') }}</label>
            <textarea id="{{ $promptId }}" class="jf-m-starter-prompt" readonly rows="12">{{ $prompt }}</textarea>
            @include('front.mobile.templates.partials-copy', ['target' => $promptId, 'label' => __('front.templates.copy_once'), 'block' => true])
        </div>
    </details>

    <p class="jf-m-muted jf-m-starter-inline">{!! $foot !!}</p>
</x-m::page>
@endsection

@section('mobile_actions')
    @include('front.mobile.templates.partials-copy', ['target' => $promptId, 'label' => __('front.templates.copy_prompt'), 'variant' => 'soft'])
    <form class="jf-m-starter-apply" method="post" action="{{ route('front.templates.apply', ['slug' => $template['slug']]) }}">
        @csrf
        <x-m::button variant="primary" block>
            {{ ($currentSkin ?? null) === $template['slug'] ? __('front.templates.applied_now') : __('front.templates.apply') }}
        </x-m::button>
    </form>
@endsection
