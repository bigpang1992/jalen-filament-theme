<x-filament-panels::page class="admin-dashboard-jalen">
    @php
        $adminName = $stats['admin_name'] ?? __('jalen-filament-theme::foundation.dash.admin_fallback');
        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 6 => __('jalen-filament-theme::foundation.dash.greeting.night'),
            $hour < 12 => __('jalen-filament-theme::foundation.dash.greeting.morning'),
            $hour < 18 => __('jalen-filament-theme::foundation.dash.greeting.afternoon'),
            default => __('jalen-filament-theme::foundation.dash.greeting.evening'),
        };
        $today = now()->translatedFormat((string) __('jalen-filament-theme::foundation.dash.date_format'));
        $kpis = $stats['kpis'] ?? [];
        $quickLinks = $stats['quick_links'] ?? [];
        $meters = $stats['meters'] ?? [];
        $serverItems = $stats['server'] ?? [];
        $pendingHint = $stats['pending_hint'] ?? null;
    @endphp

    <section class="dash-hero">
        <div class="dash-hero-main">
            <h2 class="dash-hero-title">{{ $greeting }}{{ app()->getLocale() === 'en' ? ', ' : '，' }}{{ $adminName }}</h2>
            <p class="dash-hero-sub">
                <span>{{ $today }}</span>
                @if (filled($pendingHint))
                    <span class="dash-dot" aria-hidden="true"></span>
                    <span>{!! $pendingHint !!}</span>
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

    <section class="dash-kpis">
        @foreach ($kpis as $kpi)
            @php
                $tone = $kpi['tone'] ?? 'brand';
                $href = $kpi['href'] ?? null;
                $tag = filled($href) ? 'a' : 'div';
            @endphp
            <{{ $tag }}
                @if (filled($href)) href="{{ $href }}" @endif
                class="dash-kpi dash-kpi--{{ $tone }}"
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
                <span class="dash-kpi-meta">{{ $kpi['meta'] ?? __('jalen-filament-theme::foundation.dash.placeholder_hint') }}</span>
            </{{ $tag }}>
        @endforeach
    </section>

    <div class="dash-columns">
        <div class="dash-col-main">
            <section class="dash-card">
                <header class="dash-card-head">
                    <div>
                        <h3 class="dash-card-title">{{ __('jalen-filament-theme::foundation.dash.todo_title') }}</h3>
                        <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.todo_sub') }}</p>
                    </div>
                </header>
                <div class="dash-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    {{ __('jalen-filament-theme::foundation.dash.todo_empty') }}
                </div>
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
                            <p class="dash-card-sub">{{ __('jalen-filament-theme::foundation.dash.quick_sub') }}</p>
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
        {{ __('jalen-filament-theme::foundation.dash.footnote') }}
    </p>
</x-filament-panels::page>
