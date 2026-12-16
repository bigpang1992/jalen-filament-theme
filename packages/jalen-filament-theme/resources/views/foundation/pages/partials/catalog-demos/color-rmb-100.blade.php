@php
    use Jalen\FilamentTheme\RmbColors;
@endphp
<div class="jalen-catalog-live jalen-rmb-palette">
    @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.color-rmb-card', [
        'note' => RmbColors::note(RmbColors::CNY_100),
        'compact' => false,
    ])
</div>
