@props(['label' => null, 'wrap' => false])
<nav {{ $attributes->class(['jf-m-chips', 'jf-m-chips--wrap' => $wrap]) }} @if ($label) aria-label="{{ $label }}" @endif>{{ $slot }}</nav>
