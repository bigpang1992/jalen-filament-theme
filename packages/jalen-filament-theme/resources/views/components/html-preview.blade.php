@php
    $label = (string) ($label ?? '');
    $html = (string) ($html ?? '');
@endphp
<div class="jalen-html-preview">
    @if ($label !== '')
        <div class="jalen-html-preview__label">{{ $label }}</div>
    @endif
    <div class="jalen-html-preview__content">
        @if ($html !== '')
            {!! $html !!}
        @else
            <span class="jalen-html-preview__empty">—</span>
        @endif
    </div>
</div>
