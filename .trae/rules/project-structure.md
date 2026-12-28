---
description: Monorepo 结构 — Laravel starter + jalen/filament-theme 包
alwaysApply: true
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 项目结构

仓库根 = **Laravel 12 应用**；可复用库在 `packages/jalen-filament-theme`（Composer `jalen/filament-theme`）。

| 路径 | 角色 |
|------|------|
| `app/Providers/Filament/` | `AdminPanelProvider`（路径、品牌 Logo、profile、Foundation 插件） |
| `app/Filament/Pages/Auth/` | `Login`（username）、`EditProfile`（头像/改密） |
| `resources/views/front/` | 公共前台 Blade（starter / 官网 cms / 落地页 / 商城 shop / 论坛 forum） |
| `resources/views/front/mobile/` | 移动端前台 Blade，与电脑版同路径；组件在 `components/`（`<x-m::*>`） |
| `public/css/front-mobile*.css` `public/js/front-mobile*.js` | 移动端样式与脚本（`jf-m-`），由 `MobileAssets` 按页面加载 |
| `public/css/front.css` | 前台基础样式（`jf-`；受 CSP 约束，**勿**挂 Tailwind CDN） |
| `public/css/front-site.css` `front-corp.css` `front-mall.css` `front-forum.css` | 官网内页、制造企业皮肤、商城皮肤、论坛商城皮肤 |
| `public/css/filament/` | Filament 核心 CSS + `jalen-*.css` / `admin-login-jalen.css` / `filament-docs.css` / 仪表盘样式 |
| `public/js/filament/` | `admin-login-screensaver.js`、`jalen-metrics.js` 等 |
| `public/images/` | 默认 `jalen-logo.svg`、登录插画等（由包资源同步） |
| `config/` | Laravel + `jalen-foundation.php` + `security.php` + `captcha.php` |
| `database/migrations/` | Laravel 系统表（users、sessions 等） |
| `packages/jalen-filament-theme/` | 主题 + Foundation + 上传压缩 + 安全中间件 + 包内迁移与资源 |
| `docs/filament/5.x/` | Filament 文档离线桩；完整同步：`php artisan filament:docs:sync` |
| `.cursor/` | AI 规则与技能（**真源**；同步见 `docs/ai-tooling.md`） |
| `.trae/` `.codebuddy/` `.qoder/` `.dsh/` `.agents/` `.claude/` | 各 AI 工具镜像目录（`composer sync-ai` 生成，勿手改） |
| `.env` | **演示环境刻意 git 跟踪并入库**（MySQL + APP_KEY + 默认管理员 + `ADMIN_PATH`）；禁止 `git rm --cached .env`；上线必改 |

## 认证

- Filament：`admin` guard + `admin_users`（Foundation `AdminUser`）。
- 登录：username + password；失败后可出图形验证码（`CAPTCHA_DISABLE`）。
- `web` guard：默认 `App\Models\User`（骨架）。
- `shop` guard：商城会员 `App\Models\Shop\Customer`；`shop` 与 `forum_shop` 使用，论坛资料在一对一的 `forum_profiles`。

## 定制边界

| 改什么 | 改哪里 |
|--------|--------|
| 通用主题 / RBAC / 系统页 / 上传压缩 / 登录皮肤 | `packages/jalen-filament-theme/` |
| 项目品牌、Panel 路径、登录/资料页壳、额外 Resource、前台文案 | `app/`、`resources/views/front/`、根 `config/`、`.env` |

## 静态资源

包内源文件在 `packages/.../resources/{css,js,images}`；启动时 `EnsuresPublicAssets::sync()` 会拷到 `public/`。缺失时：

```bash
composer run setup
# 或：php artisan filament:assets && php artisan vendor:publish --tag=jalen-assets --force
# setup 已含 storage:link；缺链接时再执行 php artisan storage:link
```
