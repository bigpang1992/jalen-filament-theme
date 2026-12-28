@if ($part === 'head')
    <link rel="stylesheet" href="{{ asset('css/front-feedback.css') }}">
@else
    <script src="{{ asset('js/front-feedback.js') }}" defer data-jf-feedback-script
        data-required="{{ __('validation.required') }}"
        data-choose="{{ __('front_feedback.rules.choose') }}"
        data-accepted="{{ __('validation.accepted') }}"
        data-upload="{{ __('front_feedback.rules.upload') }}"
        data-email="{{ __('validation.email') }}"
        data-invalid="{{ __('validation.regex') }}"
        data-min-length="{{ __('validation.min.string') }}"
        data-max-length="{{ __('validation.max.string') }}"
        data-min="{{ __('validation.min.numeric') }}"
        data-max="{{ __('validation.max.numeric') }}"
        data-fallback="{{ __('front_feedback.rules.fallback') }}"
        data-summary="{{ __('front_feedback.ui.summary') }}"
        data-summary-one="{{ __('front_feedback.ui.summary_one') }}"
        data-close="{{ __('front_feedback.ui.close') }}"
        data-labels="{{ json_encode(__('front_feedback.fields'), JSON_UNESCAPED_UNICODE) }}"></script>
@endif
