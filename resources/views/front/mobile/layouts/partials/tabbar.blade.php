<nav class="jf-m-tabbar" aria-label="{{ __('front.nav.main') }}">
    @foreach ($tabs as $tab)
        <a class="jf-m-tabbar__item{{ $tab['active'] ? ' is-active' : '' }}{{ $tab['icon'] === 'plus' ? ' jf-m-tabbar__item--primary' : '' }}" href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif>
            <span class="jf-m-tabbar__icon">
                <x-m::icon :name="$tab['icon']" />
                @if ($tab['badge'] > 0)<b class="jf-m-dot">{{ $tab['badge'] > 99 ? '99+' : $tab['badge'] }}</b>@endif
            </span>
            <span class="jf-m-tabbar__label">{{ $tab['label'] }}</span>
        </a>
    @endforeach
    @if (count($tabs) < 5)
        <a class="jf-m-tabbar__item" href="#jf-m-drawer" data-jf-m-open="jf-m-drawer" aria-controls="jf-m-drawer" aria-expanded="false">
            <span class="jf-m-tabbar__icon"><x-m::icon name="menu" /></span>
            <span class="jf-m-tabbar__label">{{ __('front_mobile.menu') }}</span>
        </a>
    @endif
</nav>
