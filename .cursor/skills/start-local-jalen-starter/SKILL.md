---
name: start-local-jalen-starter
description: 启动/停止 Jalen Filament Starter 本地环境（Laravel 12 + Filament 5 后台）。用户说「跑起来」「本地启动」「看后台」时使用。
---

# 启动 Jalen Filament Starter

仓库根即 Laravel 应用（`packages/jalen-filament-theme` 为 path Composer 包）。

默认端口 **8002**；后台路径由 `.env` 的 `ADMIN_PATH` 决定（默认 `admin`）。仓库已提交演示 `.env`。

## 前置

- PHP **8.3+**（Windows 可用 `C:\phpEnv\php\php-8.3\php.exe`）
- `composer install` 已完成
- `.env` 存在（仓库已带演示默认；缺失则 copy `.env.example`）

## 一键初始化

```powershell
cd C:\code\2026\jalen-filament-theme
composer run setup
```

等价于：确保 `.env`、SQLite 文件、`migrate`、发布 `jalen-assets` / `jalen-foundation-config`。

## 启动

```powershell
$PHP = 'C:\phpEnv\php\php-8.3\php.exe'
cd C:\code\2026\jalen-filament-theme
& $PHP artisan serve --host=127.0.0.1 --port=8002
```

Shell 常驻时用 `block_until_ms: 0`。勿占用 8001。

## 默认登录

| 项 | 值 |
|----|-----|
| URL | http://127.0.0.1:8002/admin |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx#7mQr` |

验收：`curl -s -o NUL -w "%{http_code}" http://127.0.0.1:8002/admin/login` 期望 `200`。

## 停止

查占用 8002 的 PID 后 `Stop-Process -Id <pid>`。
