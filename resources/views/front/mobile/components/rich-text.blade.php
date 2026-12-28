@props(['html' => ''])
<div {{ $attributes->class('jf-m-prose') }}>{!! \Jalen\FilamentTheme\Support\HtmlSanitizer::clean((string) $html) !!}</div>
