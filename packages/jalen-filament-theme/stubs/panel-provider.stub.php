<?php

/**
 * 接入示例（粘贴到应用的 Filament PanelProvider）：
 *
 * use Jalen\FilamentTheme\FormLayout;
 * use Jalen\FilamentTheme\JalenStyleTheme;
 * use Jalen\FilamentTheme\TableFiltersDisplay;
 *
 * $panel
 *     ->plugin(
 *         JalenStyleTheme::make()
 *             ->brandName('Your App')
 *             ->brandTagline('Admin')
 *             ->dcatTheme('indigo')
 *             ->filtersDisplay(TableFiltersDisplay::RightSide)
 *             ->formLayout(FormLayout::Block)
 *     );
 *
 * 首次接入请发布静态资源：
 *   php artisan vendor:publish --tag=jalen-assets
 */

return null;
