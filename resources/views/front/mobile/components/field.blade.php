@props(['label', 'hint' => null])
<label {{ $attributes->class('jf-m-field') }}>
    <span class="jf-m-field__label">{{ $label }}</span>
    {{ $slot }}
    @if ($hint)<small class="jf-m-hint">{{ $hint }}</small>@endif
</label>
