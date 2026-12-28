---
name: start-local-jalen-starter
description: 启动/停止 Jalen Filament Starter 本地环境（Laravel 12 + Filament 5 后台与公共前台）。用户说「跑起来」「本地启动」「看后台」「看前台」「serve」时使用。
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 启动 Jalen Filament Starter

仓库根即 Laravel 应用（`packages/jalen-filament-theme` 为 path Composer 包）。

- 默认端口 **8002**
- 后台路径：`.env` 中 `ADMIN_PATH`（默认 **`j7p3w8`**，勿用裸 `admin`）
- 演示 `.env` **刻意 git 跟踪并入库**（MySQL + `APP_KEY` + 默认管理员 + `ADMIN_PATH`）；禁止 `git rm --cached .env`；上线必改口令与密钥

## 前置

- PHP **8.3+**（Windows：把 `C:\phpEnv\php\php-8.3` 放到 `PATH` 最前，避免系统 8.2）
- **MySQL** 已启动；默认库见 `.env` 的 `DB_*`
- `composer install`（须在 PHP 8.3 下）
- 无 `.env` 时：`copy .env.example .env` 后 `php artisan key:generate`

## 初始化

```powershell
cd C:\code\2026\jalen-filament-theme
$env:Path = "C:\phpEnv\php\php-8.3;" + $env:Path
composer run setup
composer run seed
```

`setup` 含：migrate → **filament:assets** → **jalen-assets** → foundation-config → **storage:link**；`seed` 独立执行，仅空库首次初始化时跑（已有运营数据不要跑，避免覆盖）。链接已存在时再跑一次 `php artisan storage:link` 也可以。

本地/演示 `.env` 默认 `QUEUE_CONNECTION=sync`，留言邮件会当场处理。若改成 `database`，必须另开 `php artisan queue:work`。

## 启动

```powershell
$env:Path = "C:\phpEnv\php\php-8.3;" + $env:Path
php artisan serve --host=127.0.0.1 --port=8002
```

后台常驻用 IDE/Agent 后台 Shell（Cursor 可用 `block_until_ms: 0`），不要用脱离会话的 `Start-Process`。

## 访问

| 项 | 值 |
|----|-----|
| 前台 | http://127.0.0.1:8002/ |
| 关于 / 文档入口 | `/about` 、 `/docs` |
| 后台登录 | http://127.0.0.1:8002/j7p3w8/login |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx7mQr`（见 `AdminCredentials`；**不含 `#`**；上线必改） |
| 验证码 | 首次输错密码后出现；本地可临时 `CAPTCHA_DISABLE=true` |

## 验证

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/front.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/j7p3w8/login
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament/app.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/jalen-style.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/admin-login-jalen.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/js/filament/admin-login-screensaver.js
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament-docs.css
# 前台 HTML 不应含未授权 CDN（CSP 默认只允许 self；见 front-blade.mdc）
curl.exe -s http://127.0.0.1:8002/ | findstr /i "tailwindcss fonts.googleapis"
php artisan route:list --path=j7p3w8
```

前台「没样式」→ 先查 CSP + `front.css`（`.codebuddy/rules/front-blade.md`）。后台样式 404 → `publish-jalen-assets`。
