@php
    use Jalen\FilamentTheme\Foundation\Support\AdminLocale;

    $current = AdminLocale::resolve();
    $variant = $variant ?? 'auth';
@endphp

<nav
    class="jalen-locale-switcher jalen-locale-switcher--{{ $variant }}"
    aria-label="{{ __('jalen-filament-theme::foundation.locale.aria') }}"
>
    @foreach (AdminLocale::SWITCHABLE as $code => $short)
        @php
            $active = $current === $code;
            $url = AdminLocale::switchUrl($code);
        @endphp
        <form method="POST" action="{{ $url }}" class="jalen-locale-switcher__form">
            @csrf
            <button
                type="submit"
                class="jalen-locale-switcher__btn{{ $active ? ' is-active' : '' }}"
                @if ($active) aria-current="true" @endif
                title="{{ AdminLocale::nativeName($code) }}"
            >
                {{ $short }}
            </button>
        </form>
    @endforeach
</nav>
