---
description: 公共前台 Blade SSR 约定（视图 / CSS / 路由 / CSP / 验收）
alwaysApply: false
globs: "resources/views/front/**,public/css/front.css,public/js/**,routes/web.php,config/security.php"
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 前台开发规范（Blade SSR）

本 Starter 前台是**轻量公共页**，无强制 Vite/npm 构建链。

## 放哪

| 内容 | 路径 |
|------|------|
| 布局 / 页面 | `resources/views/front/`（布局在 `layouts/`；官网 `cms/`、落地页 `landing/`、商城 `shop/`） |
| 样式 | `public/css/front.css` 为底；官网加 `front-site.css` / `front-corp.css`，商城加 `front-mall.css`（类名 `jf-`） |
| 路由 | `routes/web.php`（`front.*` 命名；默认语言无前缀，其它语言带 `/{locale}`） |

## 硬性禁止（CSP / 外链样式）

默认 `config/security.php` → `headers.csp`（`SecurityHeaders` 中间件下发）：

- `script-src 'self' 'unsafe-inline' 'unsafe-eval'`
- `style-src 'self' 'unsafe-inline'`
- `font-src 'self' data:`

**因此以下写法在浏览器会被 CSP 直接拦截，页面看似「没样式 / 没脚本」：**

- `cdn.tailwindcss.com` / 任意 Tailwind Play CDN
- Google Fonts（`fonts.googleapis.com` / `fonts.gstatic.com`）及同类字体 CDN
- 未列入 CSP 的 JS/CSS CDN（BootCDN、unpkg、jsDelivr 等）

**正确做法：**

1. 样式写进 **本站** `public/css/*.css`，Blade 用 `asset('css/…')`。
2. 脚本同理 `public/js/*.js` + `asset('js/…')`。
3. 字体：系统字体栈，或把字体文件放到 `public/fonts/` 并用本地 `@font-face`。
4. 需要第三方域名时：**先改** `config/security.php` 的 CSP（并说明安全影响），再引用；禁止「先挂 CDN、不管 CSP」。
5. 业务仓从静态 HTML（常含 Tailwind CDN）迁移时，必须改成自包含 CSS，**不要**原样拷贝 CDN `<script>`。

## 前台可视化编辑（Visual Edit）

主题包通用组件（供业务仓复用）：

| 项 | 说明 |
|----|------|
| 门禁 | `Jalen\FilamentTheme\VisualEdit\VisualEdit::enabled($permission)` |
| 壳 | `@include('jalen-filament-theme::visual-edit.shell', ['saveUrl'=>..., 'hubUrl'=>..., 'seo'=>...])` |
| DOM | `data-ve-edit` / `data-ve-label` / `data-ve-html="1"` |
| 保存 | 继承 `VisualEdit\Http\SavesVisualEditPatches` + 实现 `VisualEditStore` |
| 资源 | `public/css|js/filament/jalen-visual-edit.*`（CSP 本地，勿 CDN）；壳内用 `@push('head')` / `@push('scripts')`，**勿**在 include 顶层写裸 `<link>`/`<script>` |

业务页负责：权限 slug、字段埋点、Store 白名单与落库/落 JSON。

## 约定

- 品牌名与 Logo 由 `front.*` 视图共享：`SiteSetting::current()` 的 `brandName()` / `brandLogoUrl()`；名称为空回退 `config('app.name')`，无 Logo 回退 `images/jalen-logo.svg`。后台入口用 `config('jalen-foundation.admin_path')`，**不要**写死 `/admin`。
- 含中文的 Blade/CSS/Markdown 用编辑器写入，保证 UTF-8。
- **最小 diff**：不借机重构后台、不拷贝业务仓电商页面。
- 样式用 `jf-` 前缀，避免与 Filament / Jalen 后台类名冲突。
- 表单 `input` / `textarea` / `select` 和搜索框保持近直角（约 `2px`），不要做成胶囊或大圆角；卡片、按钮、标签可以圆润。多行框要够高，文字完整可见。

## 验收（前台样式必做视觉断言）

仅 curl 页面 200 **不够**。改动前台布局/CSS/Blade 后至少：

1. curl `/`、`/about` 与 `css/front.css` 均为 200。
2. HTML **不含** `cdn.tailwindcss.com` / `fonts.googleapis.com`（除非已显式扩 CSP）。
3. 浏览器或 CDP 确认顶栏/主内容有布局样式（非默认蓝链 + 全宽裸堆叠）。

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/front.css
curl.exe -s http://127.0.0.1:8002/ | findstr /i "tailwindcss fonts.googleapis"
```
