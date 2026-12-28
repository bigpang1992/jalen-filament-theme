---
description: 公共前台 Blade SSR 约定（视图 / CSS / 路由 / CSP / 验收）
alwaysApply: false
globs: "resources/views/front/**,public/css/front*.css,public/js/**,routes/web.php,config/security.php,config/front-mobile.php,app/Support/Mobile/**,app/Support/FrontPage/**"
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
| 布局 / 页面 | `resources/views/front/`（布局在 `layouts/`；官网 `cms/`、落地页 `landing/`、商城 `shop/`、论坛 `forum/`） |
| 样式 | `public/css/front.css` 为底；官网加 `front-site.css` / `front-corp.css`，商城加 `front-mall.css`，论坛商城加 `front-forum.css` 与 `front-forum-{area}.css`（类名 `jf-`） |
| 移动端 | `resources/views/front/mobile/`、`public/css/front-mobile*.css`、`public/js/front-mobile*.js`（类名 `jf-m-`） |
| 路由 | `routes/web.php` 及 `routes/front/*.php`（`front.*` 命名；默认语言无前缀，其它语言带 `/{locale}`） |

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
- 论坛商城的页头、页脚和商城容器放在 `front/forum/layout/`，不要继续往 `layouts/app.blade.php` 堆内容。商城页由 `ForumLayout::isMallPage()` 判定，`jf-skin-mall` 只挂在 `.jf-forum-mall` 上。
- 论坛楼层正文用 `ForumContentHooks::renderPost()` 输出，其它论坛 Markdown 用 `ForumContent::render()`；帖子列表只用 `excerpt`，不要直接输出付费帖正文。
- 表单 `input` / `textarea` / `select` 和搜索框保持近直角（约 `2px`），不要做成胶囊或大圆角；卡片、按钮、标签可以圆润。多行框要够高，文字完整可见。

## 移动端

- 前台控制器一律用 `FrontView::page('front.x', $data)`，不要直接 `view('front.x')`。新增或修改电脑版页面时，同步维护 `front/mobile/` 下的同名页面。
- 移动版与电脑版功能一致：入口、表单字段、操作按钮、信息和权限判断都不能少。SEO 变量与电脑版相同。
- 两端共用的页面数据放 `app/Support/FrontPage/`，通过 `FrontPageComposers` 注入；移动模板里不新增数据库查询。
- 页面继承 `front.mobile.layouts.app`，账号页可用 `front.mobile.layouts.account`。吸底按钮写在 `@section('mobile_actions')`，用 `form` 属性关联原表单。
- 优先使用 `<x-m::*>` 组件和 `--jf-m-*` 令牌。富文本用 `<x-m::rich-text>`。分页用 `front.mobile.pagination`。
- 移动端不加载电脑版 CSS。区域资源由 `MobileAssets` 选择。
- 触控区不小于 44px，输入框字号 16px，CSS 使用逻辑属性以支持 RTL。
- 新增文案写入 `lang/*/front_mobile*.php`，各语言键一致。
- 新页面加入 `tests/Feature/Mobile/` 的 `assertMobileParity()`。

## 验收（前台样式必做视觉断言）

仅 curl 页面 200 **不够**。改动前台布局/CSS/Blade 后至少：

1. curl `/`、`/about` 与 `css/front.css` 均为 200。
2. HTML **不含** `cdn.tailwindcss.com` / `fonts.googleapis.com`（除非已显式扩 CSP）。
3. 浏览器或 CDP 确认顶栏/主内容有布局样式（非默认蓝链 + 全宽裸堆叠）。
4. 移动版在 375px 宽度下无横向溢出、无脚本错误。

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/front.css
curl.exe -s http://127.0.0.1:8002/ | findstr /i "tailwindcss fonts.googleapis"
```
