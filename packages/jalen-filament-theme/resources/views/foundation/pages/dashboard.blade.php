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
        $kpis = $stats['placeholder_kpis'] ?? [];
    @endphp

    <section class="dash-hero">
        <div class="dash-hero-main">
            <h2 class="dash-hero-title">{{ $greeting }}{{ app()->getLocale() === 'en' ? ', ' : '，' }}{{ $adminName }}</h2>
            <p class="dash-hero-sub">{{ $today }}</p>
        </div>
    </section>

    <section class="dash-kpis">
        @foreach ($kpis as $kpi)
            <div class="dash-kpi dash-kpi--brand">
                <span class="dash-kpi-label">{{ $kpi['label'] }}</span>
                <span class="dash-kpi-value">{{ $kpi['value'] }}</span>
                <span class="dash-kpi-meta">{{ __('jalen-filament-theme::foundation.dash.placeholder_hint') }}</span>
            </div>
        @endforeach
    </section>

    <p class="dash-footnote">
        {{ __('jalen-filament-theme::foundation.dash.footnote') }}
    </p>
</x-filament-panels::page>