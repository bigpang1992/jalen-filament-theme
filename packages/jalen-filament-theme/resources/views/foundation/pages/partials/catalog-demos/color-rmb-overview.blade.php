@php
    use Jalen\FilamentTheme\RmbColors;
    $notes = RmbColors::notes();
@endphp

<div class="jalen-catalog-live jalen-rmb-palette">
    <p class="jalen-catalog-hint">真源 <code>Jalen\FilamentTheme\RmbColors</code> · Soft+Compact 默认取 20 元棕色</p>
    <div class="jalen-rmb-palette__grid">
        @foreach ($notes as $note)
            @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.color-rmb-card', ['note' => $note, 'compact' => true])
        @endforeach
    </div>
</div>
