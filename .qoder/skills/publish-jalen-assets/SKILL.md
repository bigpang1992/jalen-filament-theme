---
name: publish-jalen-assets
description: 发布/同步 Jalen 主题静态资源到 public（登录样式、屏保、文档 CSS、Logo、Metrics）。用户说「没样式」「CSS 404」「屏保不转」「文档页样式乱」或改了 packages 内 css/js/images 时使用。
---

<!--
  本文件由 scripts/sync-ai-tooling.php 从 .cursor/ 生成，请勿手改。
  真源：.cursor/rules 与 .cursor/skills；改完后执行：php scripts/sync-ai-tooling.php
-->
# 发布 Jalen 静态资源

包内源文件：`packages/jalen-filament-theme/resources/{css,js,images}`  
运行时路径：`public/css|js/filament/`、`public/images/`

## 一键

```powershell
$env:Path = "C:\phpEnv\php\php-8.3;" + $env:Path
cd C:\code\2026\jalen-filament-theme
php artisan vendor:publish --tag=jalen-assets --force
php artisan filament:assets
php artisan storage:link
```

`EnsuresPublicAssets::sync()` 在包 ServiceProvider boot 时也会自动拷贝；手工 publish 用于强制覆盖。同步后校验：`php scripts/check-jalen-assets.php` 或 `php artisan jalen:assets:check`（内容 sha256 不一致时退出码为 1）。

## 常见资源对照

| 资源 | public 路径 |
|------|-------------|
| 主题壳 | `css/filament/jalen-style.css` |
| 图标选择 / TreeSelect | `css/filament/jalen-form-pickers.css`（SoftCompact 也注入） |
| 登录页 | `css/filament/admin-login-jalen.css` |
| 登录屏保 | `js/filament/admin-login-screensaver.js` |
| 文档页 | `css/filament/filament-docs.css` |
| 仪表盘 | `css/filament/admin-dashboard-jalen.css` |
| Logo / 插画 | `images/jalen-logo.svg`、`images/admin-login/login_left.png` |
| Metrics | `js/filament/jalen-metrics.js`、`apexcharts.min.js` |
| 前台可视化编辑 | `css/filament/jalen-visual-edit.css`、`js/filament/jalen-visual-edit.js` |

## 验收

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/jalen-style.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/admin-login-jalen.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/js/filament/admin-login-screensaver.js
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/css/filament/filament-docs.css
curl.exe -s -o NUL -w "%{http_code}`n" http://127.0.0.1:8002/images/jalen-logo.svg
```

全部应为 **200**。头像/站点 Logo 上传还依赖 `storage:link`。

JL-FIELD-UPLOAD 预览依赖主题注入的 `image-lightbox`（非本技能的静态资源 publish）；缺它则缩略图空白。

## 改包内资源后

1. 改 `packages/.../resources/...`
2. 执行上面的 publish（或等下次请求触发 sync）
3. 浏览器强刷（带 `?v=filemtime` 一般可自动破缓存）
