<button
    type="button"
    class="jf-m-btn jf-m-btn--{{ $variant ?? 'primary' }}{{ ($block ?? false) ? ' jf-m-btn--block' : '' }}"
    data-copy
    data-copy-target="#{{ $target }}"
    data-copy-ok="{{ __('front.copy.ok') }}"
    data-copy-fail="{{ __('front.copy.fail') }}"
    @if ($hint ?? null) title="{{ $hint }}" @endif
>{{ $label }}</button>
