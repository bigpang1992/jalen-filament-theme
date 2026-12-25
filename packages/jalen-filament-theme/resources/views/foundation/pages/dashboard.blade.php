<x-filament-panels::page class="admin-dashboard-jalen">
    @php
        $today = now()->translatedFormat((string) __('jalen-filament-theme::foundation.dash.date_format'));
        $kpis = $stats['kpis'] ?? [];
        $quickLinks = $stats['quick_links'] ?? [];
        $meters = $stats['meters'] ?? [];
        $serverItems = $stats['server'] ?? [];
        $checks = $stats['checks'] ?? [];
        $pendingHint = $stats['pending_hint'] ?? null;
        $opsHref = $stats['ops_href'] ?? '';
        $deskHref = $stats['desk_href'] ?? '';
    @endphp

    <section class="dash-hero">
        <div class="dash-hero-main">
            <h2 class="dash-hero-title">{{ __('jalen-filament-theme::foundation.nav.system_overview') }}</h2>
            <p class="dash-hero-sub">
                <span>{{ $today }}</span>
                @if (filled($pendingHint))
                    <span class="dash-dot" aria-hidden="true"></span>
                    <span>{{ $pendingHint }}</span>
                @endif
            </p>
        </div>
        @if ($quickLinks !== [])
            <div class="dash-hero-actions">
                @foreach (array_slice($quickLinks, 0, 2) as $i => $link)
                    <a
                        class="dash-btn {{ $i === 0 ? 'dash-btn-primary' : '' }}"
                        href="{{ $link['href'] }}"
                    >{{ $link['label'] }}</a>
                @endforeach
            </div>
        @endif
    </section>

    @if ($kpis !== [])
        <section @class(['dash-kpis', 'dash-kpis--quad' => count($kpis) === 4, 'dash-kpis--wide' => count($kpis) > 4])>
            @foreach ($kpis as $kpi)
                @php
                    $tone = $kpi['tone'] ?? 'brand';
                    $href = $kpi['href'] ?? null;
                    $tag = filled($href) ? 'a' : 'div';
                @endphp
                <{{ $tag }}
                    @if (filled($href)) href="{{ $href }}" @endif
                    class="dash-kpi dash-kpi--{{ $tone }}{{ ! empty($kpi['alert']) ? ' is-alert' : '' }}"
                >
                    @if (! empty($kpi['icon']))
                        <span class="dash-kpi-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $kpi['icon'] }}" />
                            </svg>
                        </span>
                    @endif
                    <span class="dash-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="dash-kpi-value">{{ $kpi['value'] }}</span>
                    <span class="dash-kpi-meta">{{ $kpi['meta'] ?? '' }}</span>
                </{{ $tag }}>
            @endforeach
        </section>
    @endif

    <div class="dash-columns">
        <div class="dash-col-main">
            <section class="dash-card">
                <header class="dash-card-head">
                    <div>
                        <h3 class="dash-card-title">{{ __('jalen-filament-theme::foundation.dash.health_title') }}</h3>
                        <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.health_sub') }}</p>
                    </div>
                    @if (filled($opsHref))
                        <a class="dash-more" href="{{ $opsHref }}">{{ __('jalen-filament-theme::foundation.dash.health_more') }}</a>
                    @endif
                </header>
                @forelse ($checks as $check)
                    <div class="dash-row">
                        <span class="dash-row-body">
                            <span class="dash-row-title">{{ $check['label'] }}</span>
                            <span class="dash-row-meta">{{ $check['value'] }}</span>
                        </span>
                        <span @class(['dash-check', 'is-warn' => ! empty($check['alert'])])>{{ $check['status'] }}</span>
                    </div>
                @empty
                    <div class="dash-empty">{{ __('jalen-filament-theme::foundation.dash.health_empty') }}</div>
                @endforelse
            </section>

            @if ($serverItems !== [])
                <section class="dash-card">
                    <header class="dash-card-head">
                        <div>
                            <h3 class="dash-card-title">{{ __('jalen-filament-theme::foundation.dash.server_title') }}</h3>
                            <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.server_sub') }}</p>
                        </div>
                    </header>
                    <dl class="dash-server-grid">
                        @foreach ($serverItems as $item)
                            <div class="dash-server-item">
                                <dt>{{ $item['label'] }}</dt>
                                <dd>{{ $item['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>

        <aside class="dash-col-side">
            @if ($meters !== [])
                <section class="dash-card dash-panel">
                    <header class="dash-card-head">
                        <div>
                            <h3 class="dash-card-title">{{ __('jalen-filament-theme::foundation.dash.status_title') }}</h3>
                            <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.status_sub') }}</p>
                        </div>
                    </header>
                    @foreach ($meters as $meter)
                        <div @class(['dash-meter', 'dash-meter--warn' => ! empty($meter['warn'])])>
                            <div class="dash-meter-head">
                                <span>{{ $meter['label'] }}</span>
                                <strong>{{ $meter['value'] }}%</strong>
                            </div>
                            <div class="dash-bar" role="progressbar" aria-valuenow="{{ $meter['value'] }}" aria-valuemin="0" aria-valuemax="100">
                                <i style="width: {{ max(0, min(100, (int) $meter['value'])) }}%"></i>
                            </div>
                            @if (! empty($meter['foot']))
                                <div class="dash-meter-foot">{{ $meter['foot'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif

            @if ($quickLinks !== [])
                <section class="dash-card dash-panel">
                    <header class="dash-card-head">
                        <div>
                            <h3 class="dash-card-title">{{ __('jalen-filament-theme::foundation.dash.quick_title') }}</h3>
                            <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.system_quick_sub') }}</p>
                        </div>
                    </header>
                    <div class="dash-links">
                        @foreach ($quickLinks as $link)
                            <a class="dash-link" href="{{ $link['href'] }}">
                                <span>{{ $link['label'] }}</span>
                                <span class="dash-link-arrow" aria-hidden="true">→</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>

    <p class="dash-footnote">
        {{ __('jalen-filament-theme::foundation.dash.system_footnote') }}
        @if (filled($deskHref))
            <a href="{{ $deskHref }}">{{ __('jalen-filament-theme::foundation.nav.dashboard') }}</a>
        @endif
    </p>
</x-filament-panels::page>
