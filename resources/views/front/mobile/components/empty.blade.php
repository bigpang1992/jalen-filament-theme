@props(['message'])
<div {{ $attributes->class('jf-m-empty') }}>
    <p>{{ $message }}</p>
    {{ $slot }}
</div>
