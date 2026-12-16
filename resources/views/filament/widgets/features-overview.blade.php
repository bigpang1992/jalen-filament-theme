<x-filament-widgets::widget>
    @php
        $categories = $this->getCategories();
        $featureTotal = collect($categories)->sum(fn ($c) => count($c['features']));
        $cssPath = public_path('css/filament/features-overview.css');
        $cssHref = asset('css/filament/features-overview.css') . (is_file($cssPath) ? '?v=' . filemtime($cssPath) : '');
    @endphp

    <link rel="stylesheet" href="{{ $cssHref }}" data-jalen-style="features-overview">

    <div class="fo-root">
        <div class="fo-header">
            <div class="fo-header-icon">
                <x-filament::icon
                    :alias="\App\Filament\DemoIconAlias::WIDGETS_FEATURES_HEADING"
                    icon="heroicon-o-sparkles"
                />
            </div>
            <div>
                <h2 class="fo-header-title">功能总览</h2>
                <p class="fo-header-desc">点击任意功能，跳转到本 Starter 示例中的实际页面</p>
            </div>
            <div class="fo-header-badge">
                <div class="fo-header-badge-dot"></div>
                <span class="fo-header-badge-text">{{ $featureTotal }} 项功能</span>
            </div>
        </div>

        <div class="fo-grid">
            @foreach ($categories as $category)
                <div class="fo-card fo-tone-{{ $category['color'] }}">
                    <div class="fo-card-bar"></div>

                    <div class="fo-card-head">
                        <div class="fo-card-icon">
                            <x-filament::icon
                                :alias="$category['iconAlias']"
                                :icon="$category['icon']"
                            />
                        </div>
                        <div class="min-w-0">
                            <h3 class="fo-card-name">{{ $category['name'] }}</h3>
                            <p class="fo-card-count">{{ count($category['features']) }} 项</p>
                        </div>
                    </div>

                    <div class="fo-card-divider"></div>

                    <div class="fo-card-list">
                        @foreach ($category['features'] as $feature)
                            <a
                                href="{{ $feature['url'] }}"
                                wire:navigate
                                class="fo-feature"
                            >
                                <div class="fo-feature-dot"></div>

                                <div class="fo-feature-body">
                                    <div class="fo-feature-row">
                                        <p class="fo-feature-name">{{ $feature['name'] }}</p>
                                        <span class="fo-feature-tag">{{ $feature['resource'] }}</span>
                                    </div>
                                    <p class="fo-feature-desc">{{ $feature['description'] }}</p>
                                </div>

                                <x-filament::icon
                                    :alias="\App\Filament\DemoIconAlias::WIDGETS_FEATURES_LINK"
                                    icon="heroicon-m-chevron-right"
                                    class="fo-feature-chevron"
                                />
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
