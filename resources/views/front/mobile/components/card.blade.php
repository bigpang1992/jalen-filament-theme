@props(['href' => null, 'as' => 'article'])
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['jf-m-card', 'jf-m-card--link']) }}>{{ $slot }}</a>
@else
    <{{ $as }} {{ $attributes->class('jf-m-card') }}>{{ $slot }}</{{ $as }}>
@endif
