@props(['href' => null, 'variant' => 'default', 'block' => false, 'size' => null, 'type' => 'submit'])
@php
    $classes = ['jf-m-btn', 'jf-m-btn--'.$variant => $variant !== 'default', 'jf-m-btn--block' => $block, 'jf-m-btn--'.$size => $size !== null];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
