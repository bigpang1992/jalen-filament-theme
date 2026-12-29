---
description: 站点类型地基 — 模块开关、皮肤、种子、前后台边界
alwaysApply: true
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 站点类型（地基）

一次只运行一种主类型。配置真源：`config/jalen-site.php`。运行时以 `jalen_site_runtime` 为准，`.env` 的 `JALEN_SITE_KIND` 只是缺省。

| kind | 模块 | 前台 | 默认皮肤 |
|------|------|------|----------|
| `starter` | shop / hr / projects / blog 演示 | 介绍页 + 模板中心 | 可空或 starter 皮肤 |
| `official` | cms | 官网 CMS | `official-corp` |
| `landing` | cms + landing | 落地页首页 + 官网内页 | 落地页自带 skin |
| `shop` | shop | PC 商城 | `shop-mall` |
| `forum_shop` | forum + shop（固定同时启用） | 社区门户 + 论坛 + 商城 | `forum-community` |
| `forum` / `crm` / `erp` | 预留，`reserved: true` | 未实现，禁止半成品上线 | — |

## 硬性边界

- 官网产品走 `cms_products`，商城商品走 `products` / `product_skus`，禁止互相复用。
- 正式商城前台判断统一用 `AppModules::hasStorefront()`（kind 配置 `storefront`），论坛判断用 `AppModules::hasForum()`。只有首页、导航、品牌名、后台仪表盘等按类型区分的逻辑才直接比较 `SiteKind`。
- `forum_shop` 不提供单独关闭商城的开关。`/` 是社区门户，`/shop` 是商城首页，论坛路由在 `routes/front/forum.php`（`/forum/...`）。
- 商品类型 `products.product_kind` 默认实物；数字商品、论坛积分抵现只在 `forum_shop` 生效，纯 `shop` 行为保持不变。付费帖和有阅读权限的正文只能经 `ForumAccess::canReadBody()` 放行，`[hide]` 内容只能经 `ForumAccess::canSeeHidden()` 放行。受保护正文中的图片必须是私有论坛图片。
- 皮肤 slug 必须属于当前 kind：`FrontTemplates::find($slug, $kind)`。后台「站点类型」的皮肤选项随所选类型变化。
- 新业务 Resource 放 `app/Filament/Resources/`，用 `GatesAppModule` 或 `HasDemoResourceLabels`，`$permissionPrefix` 对上模块名。
- 前台路由挂 `routes/web.php`：默认语言无前缀，其它语言 `/{locale}/...`，默认语言前缀 301 到无前缀页。关闭的模块必须 404，不能只藏导航。
- 切类型走 `SiteRuntime::setKind()`，会清掉不匹配皮肤、按需播种、同步权限。不要手改一堆开关却不播种。
- 演示数据品牌、地址、电话、邮箱必须虚构。支付不接真实密钥。
- 智能客服只在 `official` / `landing` / `shop` / `forum_shop` 开放。判断用 `AppModules::hasCustomerService()`。`starter` 入口不出现，`/cs/*` 必须 404。
- 预留类型未实现前，不要把空模块写进 `implemented()`，也不要在 README 里写成已经能用。

## 新增一种站点类型时（按顺序）

1. `config/jalen-site.php` 增加 kind 与 modules；需要的权限写进 `modules.*.permission`。
2. `SiteKind` 常量、`SiteSeeder` 播种、默认皮肤（如有）。
3. 后台 Resource / Page，前台 Controller + Blade + 本地 CSS（`jf-`），七语文案。
4. `FrontNav`、`HomeController`、sitemap、模板目录 `kinds`。
5. Feature 测试：切换后首页 200、关键页可用、其它类型入口 404。
6. 更新 `docs/developer.md`、`README.md`（白话）、本规则与改动地图，再 `composer sync-ai`。

未完成上表前，保持 `reserved: true`。
