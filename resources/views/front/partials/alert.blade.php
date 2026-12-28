@php
    $alertType = $type ?? 'info';
    $alertRole = in_array($alertType, ['error', 'warning'], true) ? 'alert' : 'status';
@endphp
<div class="jf-alert jf-alert--{{ $alertType }}" role="{{ $alertRole }}" data-jf-alert="{{ $alertType }}" @if ($alertType === 'success') data-jf-autohide @endif>
    @include('front.partials.feedback-icon', ['type' => $alertType])
    <div class="jf-alert__body">
        <span class="jf-skip">{{ __('front_feedback.ui.'.$alertType) }}</span>
        <p class="jf-alert__text">{{ $message }}</p>
    </div>
    <button class="jf-alert__close" type="button" data-jf-dismiss aria-label="{{ __('front_feedback.ui.close') }}" hidden>
        <svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m4 4 8 8M12 4l-8 8"/></svg>
    </button>
</div>
