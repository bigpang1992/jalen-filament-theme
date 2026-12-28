@props(['label' => null])
<div {{ $attributes->class('jf-m-carousel') }} @if ($label) role="region" aria-label="{{ $label }}" @endif tabindex="0">{{ $slot }}</div>
