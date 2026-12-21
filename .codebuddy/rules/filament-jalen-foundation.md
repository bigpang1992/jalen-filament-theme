---
description: Filament 5 + Jalen 主题、Foundation、登录/上传/文档约定
alwaysApply: false
globs: "app/Filament/**,app/Providers/Filament/**,packages/jalen-filament-theme/**,config/jalen-foundation.php,config/security.php,config/captcha.php"
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# Filament / Jalen / Foundation

## 版本与依赖

- PHP **^8.3**、Laravel **12**、Filament **5**。
- 树表：`alareqi/filament-tree`；验证码：`mews/captcha`；图片：`intervention/image`。

## 主题插件 `JalenStyleTheme`

- 注册于 `AdminPanelProvider::plugin()`。
- 常用：`brandTagline()`、`dcatTheme('indigo')`、`filtersDisplay()`、`formLayout()`、`withFoundation()`、`nativeAppearance()`。
- `nativeAppearance()`：对齐官方 demo（`Color::Blue`），关闭 jalen-style / 登录插画屏保 / Dcat tokens；**仍**注入 Foundation 仪表盘局部 CSS（`admin-dashboard-jalen.css`，仅该页）；**不**关掉 Foundation 与 image-lightbox。
- 登录品牌名可留空，回退 `Panel::brandName()`（站点设置优先）。
- 静态资源：`EnsuresPublicAssets::sync()` 或 `vendor:publish --tag=jalen-assets`。
- 表单输入框（含 `.fi-input-wrp`、textarea、select、表格搜索）用近直角，不要胶囊圆角；按钮、徽章、侧栏项可以圆润。多行框要完整显示文字，禁止 `overflow: hidden` 裁切。

## Panel 壳（`AdminPanelProvider`）

- `path` ← `config('jalen-foundation.admin_path')` / `ADMIN_PATH`（默认 `j7p3w8`）。
- 演示 `.env` 刻意 git 跟踪（含 `ADMIN_PATH`）；禁止 `git rm --cached .env`。上线必改口令与密钥。
- `login(Login::class)`；`profile(EditProfile::class, isSimple: false)`（资料页用侧栏布局，勿 simple）。
- `brandName` / `brandLogo` 接 `SiteSetting::current()`；未设 Logo 回退 `images/jalen-logo.svg`。
- **不要**调用不存在的 `Panel::defaultLocale()` / `Panel::locale()`。

## Foundation

- 配置：`config/jalen-foundation.php`、`config/security.php`、`config/captcha.php`。
- 开箱管理员：`AdminCredentials::USERNAME` / `INITIAL_PASSWORD`（**不含 `#`**，避免 Dotenv 截断）。
- `FoundationConfig::$guard = 'admin'` 须在 Panel 注册前设置。
- 权限 slug：`module.action`；基线见 `AdminPermissions::definitions()`。

## CSP（与前台强相关）

- `SecurityHeaders` 下发 `config('security.headers.csp')`：默认 **script/style/font 仅 `'self'`**（另有 unsafe-inline/eval）。
- 改前台时若要引 CDN，必须**先扩 CSP**；默认路径是本地 `public/css` / `public/js`。详见 `.codebuddy/rules/front-blade.md`。
- 从含 Tailwind CDN 的静态 HTML 迁到 Laravel 时，禁止原样拷贝 CDN；改为自包含 CSS。

## 登录与资料

- Username 登录：`app/Filament/Pages/Auth/Login` → `UsernameLogin`。
- 登录皮肤：`admin-login-jalen.css` + `login-brand` + `admin-login-screensaver.js`（仅登录 scope）。
- 资料页：`EditProfile`（头像走 JL-FIELD-UPLOAD + `AdminUpload`）。
- 验证码：失败后出现；`CAPTCHA_DISABLE=true` 可关。

## 图片上传（JL-FIELD-UPLOAD + 压缩）

标准写法（站点 Logo / 头像 / 业务图统一）：

```php
AdminUpload::applyImageLimits(
    ImageUpload::style(
        FileUpload::make('…')->disk('public')->directory('…')->nullable(),
        ImageUpload::VARIANT_COVER // 头像用 VARIANT_SQUARE
    ),
    2048 // 期望上限 KB
);
```

- **UI**：`ImageUpload::style()` / `gallery()`（CSS 会隐藏 FilePond 原生预览）。
- **预览卡**：依赖主题注入的 `components/image-lightbox`（`JalenStyleTheme` `BODY_END`）；缺它则缩略图空白。
- **压缩**：仍靠外层 `AdminUpload::applyImageLimits`（≤约 200KB 原样；更大缩边转 webp）。
- 落盘 `public` disk → 需 `php artisan storage:link`。
- 勿再叠 `->avatar()` / 自写 `imagePreviewHeight`（由 `ImageUpload::style` 接管）。

## 按钮与表单

- 优先 `Buttons`、`FormActions`、`ButtonRole`。
- 大改样式先查 `packages/.../resources/css/jalen-style.css`。

## Filament 文档页

- `FilamentDocs` 读 `docs/filament/5.x`；样式 `filament-docs.css`（`JalenStyleTheme` `HEAD_END` + `scopes: FilamentDocs`）。
- 该目录默认是桩，可预览；全文：`php artisan filament:docs:sync`。前台 `/docs` 是 Starter 入口页（`front.docs`）。

## Livewire / Filament Page·Widget 视图（防黑屏）

**禁止**在 Filament `Page` / `Widget` Blade **顶层**写 `<link>` / 多根兄弟节点（`<link>` + 内容 + `</x-filament-panels::page>` 外的 `<script>`）。  
Filament 5 下 Page 视图 HTML 常不在 Livewire `wire:id` 内；Livewire morph（如 `loadDemo`、`wire:model.live`）会把 `<link>` 当成根并**掏空主内容**（组件库 metrics 黑屏即此因）。

**正确注入 CSS：**

| 场景 | 做法 |
|------|------|
| 主题包页（组件库 / 文档 / 仪表盘） | `JalenStyleTheme` → `FilamentView::registerRenderHook(HEAD_END, …, scopes: XxxPage::class)` |
| 应用壳 Widget（如 FeaturesOverview） | `AdminPanelProvider` → `$panel->renderHook(HEAD_END, …, scopes: [Dashboard::class, Welcome::class])` |
| 前台 SSR | 布局 `@stack('head')`；子页 / include 用 `@push('head')` |

**UTF-8 BOM：** Blade/PHP **禁止**带 `EF BB BF`。部分写入工具会加 BOM；写完后若首字节是 BOM 必须剥掉，否则 morph 同样易乱。

**自检：** 改完含 Livewire 交互的 Page/Widget 后，触发一次重渲染（懒加载 / 搜索 / 下拉），确认主内容仍在、`<link data-*>` 只在 `<head>`。
