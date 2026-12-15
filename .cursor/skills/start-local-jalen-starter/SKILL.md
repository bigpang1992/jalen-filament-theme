---
name: start-local-jalen-starter
description: 启动/停止 Jalen Filament Starter 本地环境（Laravel 12 + Filament 5 后台与公共前台）。用户说「跑起来」「本地启动」「看后台」「看前台」时使用。
---

# 启动 Jalen Filament Starter

仓库根即 Laravel 应用（`packages/jalen-filament-theme` 为 path Composer 包）。

- 默认端口 **8002**
- 后台路径：`.env` 中 `ADMIN_PATH`（默认 `j7p3w8`，勿用裸 `admin`）
- 演示 `.env` 已入库；上线必改口令与 `APP_KEY`

## 前置

- PHP **8.3+**（Windows：`C:\phpEnv\php\php-8.3\php.exe`）
- **MySQL** 已启动；默认库 `jalen_filament`（见 `.env` 的 `DB_*`）
- `composer install`
- 无 `.env` 时：`copy .env.example .env` 后 `php artisan key:generate`

## 初始化（含静态资源）

```powershell
cd C:\code\2026\jalen-filament-theme
composer run setup
```

`setup` 含：migrate（MySQL）→ **filament:assets** → **jalen-assets** → foundation-config。

## 启动

```powershell
$PHP = 'C:\phpEnv\php\php-8.3\php.exe'
& $PHP artisan serve --host=127.0.0.1 --port=8002
```

## 访问

| 项 | 值 |
|----|-----|
| 前台 | http://127.0.0.1:8002/ |
| 关于 / 文档 | `/about` 、 `/docs` |
| 后台登录 | http://127.0.0.1:8002/j7p3w8/login |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx7mQr`（见 `AdminCredentials`；上线必改） |

## 验证

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/j7p3w8/login
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament/app.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/jalen-style.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/admin-login-jalen.css
php artisan route:list --path=j7p3w8
```
