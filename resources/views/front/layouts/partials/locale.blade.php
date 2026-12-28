@php use App\Support\FrontLocale; @endphp
@if (FrontLocale::showSwitcher())
<details class="jf-locale" data-jf-locale>
    <summary class="jf-locale__trigger" aria-label="{{ __('front.nav.locale') }}: {{ FrontLocale::label($locale) }}">
        <span class="jf-locale__globe" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"/>
                <path d="M3 12h18"/>
                <path d="M12 3a14 14 0 0 1 0 18"/>
                <path d="M12 3a14 14 0 0 0 0 18"/>
            </svg>
        </span>
        <span class="jf-locale__short">{{ FrontLocale::short($locale) }}</span>
        <span class="jf-locale__chevron" aria-hidden="true">
            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 4.5 6 7.5 9 4.5"/>
            </svg>
        </span>
    </summary>
    <ul class="jf-locale__menu" role="listbox" aria-label="{{ __('front.nav.locale') }}">
        @foreach (FrontLocale::switcherOptions() as $code => $label)
            <li role="none">
                @if ($code === $locale)
                    <span class="jf-locale__option is-active" role="option" aria-selected="true" aria-current="true">
                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                        <span class="jf-locale__label">{{ $label }}</span>
                        <span class="jf-locale__check" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12.5 10 17.5 19 7"/>
                            </svg>
                        </span>
                    </span>
                @else
                    <a class="jf-locale__option" role="option" aria-selected="false" href="{{ FrontLocale::switchUrl($code) }}" hreflang="{{ FrontLocale::htmlLang($code) }}">
                        <span class="jf-locale__code">{{ FrontLocale::short($code) }}</span>
                        <span class="jf-locale__label">{{ $label }}</span>
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
</details>
@endif
