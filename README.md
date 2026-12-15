# Jalen Filament Theme

可复用的 Filament 5 后台主题基础仓库。从 TimeVip 后台主题抽取，目标是作为其它 Laravel / Filament 项目的标准主题包继续演进。

## 现状

- 命名空间：`Jalen\FilamentTheme`
- 插件入口：`JalenStyleTheme`（Filament `Plugin`）
- 已含：Dcat 对齐色板、按钮契约（`Buttons` / `FormActions`）、表单布局、表格工具栏增强、Metrics 卡片、开关/图标等主题样式
- 已剔除：TimeVip 业务耦合（如 `BrandsTableConfiguration`、仪表盘业务 Metrics）

本仓库仍在打磨中，API 可能调整。

## 安装（开发中）

```bash
composer config repositories.jalen-filament-theme vcs https://github.com/bigpang1992/jalen-filament-theme.git
composer require jalen/filament-theme:dev-main
php artisan vendor:publish --tag=jalen-assets
```

本地 path 仓库：

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../jalen-filament-theme",
      "options": { "symlink": true }
    }
  ]
}
```

## 接入 Panel

```php
use Jalen\FilamentTheme\FormLayout;
use Jalen\FilamentTheme\JalenStyleTheme;
use Jalen\FilamentTheme\TableFiltersDisplay;

$panel->plugin(
    JalenStyleTheme::make()
        ->brandName('Your App')
        ->filtersDisplay(TableFiltersDisplay::RightSide)
        ->formLayout(FormLayout::Block)
);
```

表单底栏按钮请走主题契约：

```php
use Jalen\FilamentTheme\FormActions;

return FormActions::edit($delete, $cancel, $save);
```

## 目录

```
src/                 PHP（插件、按钮契约、表单/表格增强、Metrics）
resources/css        jalen-style.css / jalen-catalog.css
resources/js         jalen-metrics.js（可选 apexcharts）
resources/views      Blade
resources/lang       语言包
stubs/               Panel 接入示例
```

## 后续优化方向

1. 组件目录（Component Library）与演示页一并迁入
2. 资产改为 Filament Asset 管道，减少 publish 依赖
3. 明确稳定 API / 语义化版本
4. 补充最小演示应用或 Pest 冒烟

## License

MIT
