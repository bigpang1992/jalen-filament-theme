@php
    $aiCs = \App\Support\AiCs\AiCsWidget::payload();
@endphp
@if (is_array($aiCs))
    <div class="jf-cs" data-jf-cs
        data-session="{{ $aiCs['sessionUrl'] }}"
        data-ask="{{ $aiCs['askUrl'] }}"
        data-history="{{ $aiCs['historyUrl'] }}"
        data-csrf="{{ $aiCs['csrf'] }}"
        data-max="{{ $aiCs['max'] }}"
        data-welcome="{{ $aiCs['welcome'] }}"
        data-sending="{{ __('front_ai_cs.sending') }}"
        data-failed="{{ __('front_ai_cs.failed') }}"
        data-rate="{{ __('front_ai_cs.rate_limited') }}">
        <button type="button" class="jf-cs__toggle" data-jf-cs-toggle aria-expanded="false" aria-controls="jf-cs-panel">
            {{ __('front_ai_cs.open') }}
        </button>
        <section class="jf-cs__panel" id="jf-cs-panel" hidden>
            <header class="jf-cs__head">
                <strong>{{ __('front_ai_cs.title') }}</strong>
                <button type="button" class="jf-cs__close" data-jf-cs-close>{{ __('front_ai_cs.close') }}</button>
            </header>
            <div class="jf-cs__log" data-jf-cs-log role="log" aria-live="polite"></div>
            <p class="jf-cs__handoff">
                <a href="{{ $aiCs['handoff']['url'] }}">{{ __('front_ai_cs.human') }}</a>
            </p>
            <form class="jf-cs__form" data-jf-cs-form>
                <label class="jf-cs__sr" for="jf-cs-input">{{ __('front_ai_cs.placeholder') }}</label>
                <textarea id="jf-cs-input" class="jf-cs__input" data-jf-cs-input rows="2" maxlength="{{ $aiCs['max'] }}" placeholder="{{ __('front_ai_cs.placeholder') }}"></textarea>
                <button type="submit" class="jf-cs__send">{{ __('front_ai_cs.send') }}</button>
            </form>
        </section>
    </div>
    @push('scripts')
        <script src="{{ asset('js/front-ai-cs.js') }}" defer></script>
    @endpush
@endif
