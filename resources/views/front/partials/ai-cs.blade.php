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
            <span class="jf-cs__toggle-icon jf-cs__toggle-icon--open" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/>
                </svg>
            </span>
            <span class="jf-cs__toggle-icon jf-cs__toggle-icon--close" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </span>
            <span class="jf-cs__toggle-label">{{ __('front_ai_cs.open') }}</span>
        </button>
        <section class="jf-cs__panel" id="jf-cs-panel" hidden>
            <header class="jf-cs__head">
                <div class="jf-cs__brand">
                    <span class="jf-cs__avatar" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 8V4H8"/>
                            <rect width="16" height="12" x="4" y="8" rx="2"/>
                            <path d="M2 14h2M20 14h2M15 13v2M9 13v2"/>
                        </svg>
                    </span>
                    <div class="jf-cs__title-wrap">
                        <strong class="jf-cs__title">{{ __('front_ai_cs.title') }}</strong>
                        <span class="jf-cs__status"><span class="jf-cs__dot" aria-hidden="true"></span>{{ __('front_ai_cs.open') }}</span>
                    </div>
                </div>
                <button type="button" class="jf-cs__close" data-jf-cs-close aria-label="{{ __('front_ai_cs.close') }}" title="{{ __('front_ai_cs.close') }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                    <span class="jf-cs__sr">{{ __('front_ai_cs.close') }}</span>
                </button>
            </header>
            <div class="jf-cs__log" data-jf-cs-log role="log" aria-live="polite"></div>
            <div class="jf-cs__handoff">
                <a class="jf-cs__handoff-link" href="{{ $aiCs['handoff']['url'] }}">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
                        <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3ZM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3Z"/>
                    </svg>
                    <span>{{ __('front_ai_cs.human') }}</span>
                    <svg class="jf-cs__handoff-arrow" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            </div>
            <form class="jf-cs__form" data-jf-cs-form>
                <label class="jf-cs__sr" for="jf-cs-input">{{ __('front_ai_cs.placeholder') }}</label>
                <textarea id="jf-cs-input" class="jf-cs__input" data-jf-cs-input rows="2" maxlength="{{ $aiCs['max'] }}" placeholder="{{ __('front_ai_cs.placeholder') }}"></textarea>
                <button type="submit" class="jf-cs__send" aria-label="{{ __('front_ai_cs.send') }}">
                    <span>{{ __('front_ai_cs.send') }}</span>
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m22 2-7 20-4-9-9-4Z"/>
                        <path d="M22 2 11 13"/>
                    </svg>
                </button>
            </form>
        </section>
    </div>
    @push('scripts')
        <script src="{{ asset('js/front-ai-cs.js') }}" defer></script>
    @endpush
@endif
