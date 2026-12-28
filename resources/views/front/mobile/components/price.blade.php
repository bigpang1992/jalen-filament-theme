@props(['value', 'old' => null])
<span {{ $attributes->class('jf-m-price') }}><strong>@money($value)</strong>@if ($old)<s>@money($old)</s>@endif</span>
