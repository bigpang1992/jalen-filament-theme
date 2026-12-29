---
description: AI 改动地图 — 常见需求该改哪些文件（减少乱搜）
alwaysApply: true
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 改动地图（先对号再动手）

| 用户意图 | 优先修改 |
|----------|----------|
| 后台入口路径 / 防扫描 | `.env` `ADMIN_PATH`、`config/jalen-foundation.php`、`AdminPanelProvider::path()` |
| 登录页样式 / 插画 / 屏保 | `packages/.../resources/css/admin-login-jalen.css`、`views/themes/jalen/login-brand.blade.php`、`resources/js/admin-login-screensaver.js` + publish |
| 登录文案 / heading | `app/Filament/Pages/Auth/Login.php` |
| 个人资料 / 自己的头像 | `app/Filament/Pages/Auth/EditProfile.php`；Panel `->profile(..., isSimple: false)` |
| 管理员 CRUD 头像 | `packages/.../Resources/AdminUsers/AdminUserResource.php` |
| 站点名 / 左上角 Logo | `SiteSettings` 表单 + `SiteSetting::brandLogoUrl()`；Panel `brandName`/`brandLogo` 闭包 |
| 后台 AI 文案 / BYOK | `packages/.../src/Ai/`、`Foundation/Pages/AiSettings.php`；字段挂 `AiTextActions::attach`；说明 `docs/ai-admin.md` |
| 前台智能客服 | `app/Support/AiCs/`、`AiCsController`、`front/partials/ai-cs`、`app/Filament/Resources/AiCs/`、`AiCsSettingsPage`；说明 `docs/ai-cs.md`。复用 AI 设置，勿另存密钥 |
| 图片上传 UI（JL-FIELD-UPLOAD） | `ImageUpload::style()` + `views/components/image-lightbox.blade.php`（主题已挂 BODY_END） |
| 图片压缩 / 上传上限 | `Support/AdminUpload.php`、`Support/Image/*`；外层必须 `applyImageLimits` |
| RBAC / 菜单 / 权限 | `packages/.../Foundation/` |
| 仪表盘 | `Foundation/Pages/Dashboard.php` + `admin-dashboard-jalen.css`（HEAD_END scopes） |
| 组件库样式 | `jalen-catalog.css` 由 `JalenStyleTheme::registerCatalogStylesRenderHook` 注入；**勿**写进 `component-library.blade.php` 顶层 |
| 欢迎页功能总览样式 | `features-overview.css` 由 `AdminPanelProvider` HEAD_END（Dashboard/Welcome）；**勿**写进 Widget Blade 顶层 `<link>` |
| 离线 Filament 文档 | `docs/filament/5.x/` 默认是桩；全文 `filament:docs:sync`。后台 `FilamentDocs` + HEAD_END `filament-docs.css`；前台 `/docs` 是入口页 |
| 安全头 / IP 白名单 / 限流 / CSP | `config/security.php`、包内 `Http/Middleware/SecurityHeaders`、`bootstrap/app.php` |
| 登录验证码 | `Auth/Pages/UsernameLogin.php`、`config/captcha.php`、`CAPTCHA_DISABLE` |
| 公共前台 | `resources/views/front/`、`public/css/front.css`、`routes/web.php`；**禁止** Tailwind CDN / 未授权字体 CDN（见 `front-blade.mdc`） |
| 移动端前台 | `resources/views/front/mobile/`、`public/css/front-mobile*.css`、`public/js/front-mobile*.js`、`lang/*/front_mobile*.php`；识别与切换 `config/front-mobile.php`、`app/Support/Mobile/`、`ViewModeController`；两端共用数据 `app/Support/FrontPage/` |
| 前台「没样式」排查 | 先看 CSP 是否拦外链 → 确认 `asset('css/front.css')` 200 → 再查 `jf-` 类名是否对上 CSS |
| 主题色 / 按钮契约 | `JalenStyleTheme`、`jalen-style.css`、`Buttons`/`FormActions` |
| 业务模块权限点 | 根 `config/jalen-foundation.php` 的 `permission_modules`（或 `AdminPermissions::registerModule`）；Resource `use HasResourcePermissions` + `$permissionPrefix`；包内只留基线 |
| 站点类型 / 模块开关 / 皮肤 | `config/jalen-site.php`、`App\Support\SiteKind`、`AppModules`、`SiteRuntime`；`php artisan jalen:site-kind` / `jalen:site-skin`；后台「站点类型」。细则见 `site-kind.mdc` |
| 官网内容 / 落地页 | `app/Filament/Resources/{Cms,Landing}`、`resources/views/front/{cms,landing}`、`routes/web.php` |
| 电商前台 / 会员 / 结算 | `app/Http/Controllers/Front/Shop*`、`app/Support/Shop*`、`resources/views/front/shop/`、`public/css/front-mall.css`；商品走 `products`，不要用官网 CMS 产品 |
| 电商后台 | `app/Filament/Resources/Shop/`、`ShopDashboard`、`ShopFinance`；图片上传后需 `storage:link` |
| 论坛商城 | `app/Http/Controllers/Front/Forum/`、`app/Support/Forum/`、`app/Models/Forum/`、`resources/views/front/forum/`、`routes/front/forum.php`、`public/css/front-forum.css`；后台 `app/Filament/Resources/Forum/`、`ForumSettingsPage` |
| 论坛私信 / 附件 / 勋章道具 / 扩展入口 | `app/Support/Forum/{Social,Content,Play}/`、`routes/front/forum/{area}.php`、`lang/*/forum_{area}.php`、`public/css/front-forum-{area}.css`、`ForumNav`、`app/Filament/Support/ForumSettingsSections/` |
| 论坛商城支付通道 / 履约 / 定时任务 | `config/shop-payments.php`、`app/Support/Shop/{Payment,Fulfillment}/`、`routes/payments.php`、`routes/console.php` |
| 虚拟商品 / 会员套餐 / 付费帖 / 论坛积分抵现 | `app/Support/Shop/`（`ShopDigital`、`ShopForumCheckout`、`ShopFulfillment`）、`ForumPaidThreads`、`ForumMemberships`、`ForumRewards`、`ForumSettings` |
| 前台多语言 | `App\Support\FrontLocale`、`SetFrontLocale`、后台「前台语言」`FrontLocaleSettings`、`lang/{locale}/front.php`、内容 `i18n` JSON；默认语言无前缀，其它语言 `/{locale}/...` |
| 演示模块开关 / 清理 | `JALEN_DEMO_MODULES`、`App\Support\DemoModules`（已收编进站点类型）；删代码 `php artisan jalen:demo:strip --force`（保留商店与论坛代码） |
| 前台公告条 / 维护模式 | `SiteSettings` 表单 + `app/Http/Middleware/FrontMaintenance.php` + `front/maintenance.blade.php` |
| 前台 SEO / sitemap | `front/layouts/app.blade.php`（canonical/hreflang/OG）、`Front/SitemapController` |
| 上线自检 / 改密 / MFA | `jalen:doctor`、`jalen:admin:reset-password`、`ProductionGuard`；MFA 开关 `jalen-foundation.mfa` |
| 部署脚本 | `update.sh`（reset 前后暂存 `.env`；只 chown 运行时目录）+ `docs/deployment.md`；上机必须遵守 `.codebuddy/rules/deploy-server.md` |

## 边界口诀

- **能进包的进包**（`packages/jalen-filament-theme`）：通用能力。
- **项目壳留壳**（`app/` + `.env`）：品牌、路径、本项目独有页。演示 `.env` 刻意跟踪入库；禁止 `git rm --cached .env`。
- 改包内 CSS/JS/图后：同步到 `public/`（`EnsuresPublicAssets` 或 publish 技能）。
