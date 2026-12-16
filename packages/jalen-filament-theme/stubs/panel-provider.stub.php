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
 *             // Soft+Compact 自有主题（推荐默认）：暖底圆润 + 桌面紧凑
 *             ->softCompactAppearance()
 *             ->filtersDisplay(TableFiltersDisplay::Panel)
 *             ->withFoundation()
 *             // 回退官方 demo 风：->nativeAppearance()
 *             // 若要 Dcat/Jalen 重皮肤，去掉 softCompactAppearance()/nativeAppearance()，改用：
 *             // ->brandName('Your App')->brandTagline('Admin')->dcatTheme('indigo')
 *             // ->filtersDisplay(TableFiltersDisplay::RightSide)->formLayout(FormLayout::Block)
 *     );
 *
 * 首次接入请发布静态资源：
 *   php artisan vendor:publish --tag=jalen-assets
 */

return null;
