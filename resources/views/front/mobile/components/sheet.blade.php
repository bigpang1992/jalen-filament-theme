@props(['label', 'icon' => 'filter', 'open' => false])
<details {{ $attributes->class('jf-m-sheet') }} data-jf-m-sheet @if ($open) open @endif>
    <summary class="jf-m-sheet__trigger">
        @if ($icon)<x-m::icon :name="$icon" size="18" />@endif
        <span>{{ $label }}</span>
    </summary>
    <div class="jf-m-sheet__panel">
        <div class="jf-m-sheet__head">
            <strong>{{ $label }}</strong>
            <button type="button" class="jf-m-iconbtn" data-jf-m-sheet-close aria-label="{{ __('front_mobile.close') }}"><x-m::icon name="close" /></button>
        </div>
        <div class="jf-m-sheet__body">{{ $slot }}</div>
    </div>
</details>
