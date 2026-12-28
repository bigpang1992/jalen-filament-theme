---
description: 本地验证分级 — PHP lint、artisan、轻量 HTTP
alwaysApply: true
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 运行时与验证

## PHP

- 须 **8.3+**。Windows 默认 `php` 若是 8.2，请显式：

```powershell
$env:Path = "C:\phpEnv\php\php-8.3;" + $env:Path
# 或：$PHP = 'C:\phpEnv\php\php-8.3\php.exe'
```

- 触及的 `.php` 文件：`php -l <文件>`。
- `composer` 也须在 PHP 8.3 下跑，否则会报 `your php version (8.2.0)`。

## 依赖与库

- 根目录：`composer install`（path 包 `packages/jalen-filament-theme`）。
- 图片压缩：`intervention/image`（主题包依赖）。
- Packagist：本仓已配 `repo.packagist.org`；勿把个人镜像密钥写入仓库。

## 初始化

```bash
composer run setup
composer run seed
# setup：migrate → filament:assets → jalen-assets → foundation-config → storage:link
# seed 独立执行：仅空库首次初始化，已有运营数据不要跑（setup 不再自动播种）
```

## 轻量冒烟

`ADMIN_PATH` 默认 `j7p3w8`，以 `.env` 为准：

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/j7p3w8/login
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament/app.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/jalen-style.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/admin-login-jalen.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/js/filament/admin-login-screensaver.js
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament-docs.css
php artisan route:list --path=j7p3w8
```

后台样式缺失 → `.codebuddy/skills/publish-jalen-assets/SKILL.md`。  
前台「没样式」→ 先查 CSP 是否拦了 CDN；样式必须本地 `css/front.css`（见 `front-blade.mdc`），勿挂 Tailwind CDN。

上传冒烟：登录后看 `/{ADMIN_PATH}/settings` 页缩略图（`.jalen-upload-thumb`，由主题 `image-lightbox` 注入）。

## 缓存与测试安全（防误删库 / 防路由错乱）

- 本地开发**不要**运行 `config:cache`、`route:cache` 或 `composer optimize-prod`（仅用于生产部署）；本地提速靠 PHP **OPcache**（`validate_timestamps=1`、`revalidate_freq=0`）。
- 存在 `bootstrap/cache/config.php` 时，Laravel 会忽略 `phpunit.xml` 的 `sqlite :memory:` 强制覆盖，`RefreshDatabase` 会直接删改 MySQL 业务库。跑 `php artisan test` 前必须确保无配置缓存（`tests/TestCase.php` 已加硬熔断兜底）。
- 清缓存、改 `.env`、切换 `site_kind`（站点类型）后，必须执行 `php artisan optimize:clear`、`php artisan filament:optimize-clear` 并**重启** `php artisan serve`，避免旧进程混用陈旧路由表报 `Route [...] not defined`。

## 禁止默认行为

- 未要求时不跑全量 PHPUnit、不长时间 `npm build`。
- 未要求时不启浏览器自动化（排障登录/验证码除外）。
