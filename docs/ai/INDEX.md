<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# 代码地图索引（先读本文件，再按需读 1 张分图）

| 地图 | 大小 | 涵盖 |
|---|---|---|
| [`map-support.md`](map-support.md) | 20.7 KB | `app/Support/` 全部服务、子域（AiCs / Forum / Shop / FrontPage / Mobile / Templates） |
| [`map-filament.md`](map-filament.md) | 11.5 KB | `app/Filament/` 后台 Resource / Page / Widget / Support |
| [`map-http-models.md`](map-http-models.md) | 3.8 KB | 控制器、中间件、Eloquent 模型、Artisan 命令 |
| [`map-package.md`](map-package.md) | 16.5 KB | `packages/jalen-filament-theme/src/` 通用主题与 Foundation 包 |
| [`map-routes.md`](map-routes.md) | 1.2 KB | `routes/*.php` 路由文件与数量 |
| [`map-front-views.md`](map-front-views.md) | 2.8 KB | `resources/views/front/` 电脑版与移动端对应清单 |
| [`map-config-lang.md`](map-config-lang.md) | 4.6 KB | `config/` 配置键、`lang/` 多语言文件、`tests/` 测试入口 |

## 其它入口

- 范例清单：[`RECIPES.md`](RECIPES.md)（加前台页 / 后台 Resource / 设置项 / 多语言 / Support / 模板）
- 需求关键词 → 文件：`.cursor/rules/change-map.mdc`
- 规则总表：`.cursor/rules/00-core.mdc`
- 操作手册（分章）：`docs/developer.md` → `docs/dev/*.md`

## 禁止整读的大数据文件（标 DATA）

修改前请先用 `rg -n` 定位键或行号，再用行范围读取：

- `app/Support/LandingDemo.php` (991 行)
- `app/Support/Templates/OfficialTemplates.php` (895 行)
- `app/Support/OfficialCatalogI18n.php` (686 行)
- `packages/jalen-filament-theme/src/ComponentCatalog.php` (566 行)
- `app/Support/Templates/OfficialTemplateLocales.php` (511 行)
- `app/Support/Templates/OfficialTemplateProducts.php` (397 行)
- `app/Support/Templates/LandingTemplates.php` (331 行)
- `app/Support/Templates/OfficialTemplateCorpLocales.php` (288 行)
- `app/Support/Templates/LandingTemplateLocales.php` (254 行)
