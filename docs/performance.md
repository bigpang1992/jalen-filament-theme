# 访问速度与本地性能

面向本 Starter（Laravel 12 + Filament 5 + 大量 demo Resource）。**不要**在日常本地开发里跑 `config:cache` / `route:cache`，否则改 `.env` / 路由后容易「改了不生效」。

## 立即做（已部分落地）

| 项 | 说明 | 预期 |
|----|------|------|
| `SESSION_DRIVER=file`、`CACHE_STORE=file` | 避免每请求读写 `sessions` / `cache` 表 | 本地 TTFB 常见降几十 ms |
| 导航菜单 / 徽章 `once()` | Filament 同请求会多次重建侧栏 | 少十数次 count / 菜单查询 |
| `SiteSetting::current()` 请求内缓存 | 去掉重复 `information_schema` | 少 2～3 次贵查询 |
| `TableExists` / `SiteKind::current()` 请求内缓存 | 前台每页原先会打几十次 `information_schema` | 内核查询从约 40 次降到个位数业务查询 |
| 前台 CSS 只由布局加载一次 | 官网内页曾重复挂 `front-site` / `front-corp` | 少 2～4 次阻塞请求 |
| 官网 / 商城成品页不挂 `front-templates.css` | 模板预览样式约 25KB，成品页用不到 | 少 1 次阻塞请求 |
| 默认 Logo 用 `jalen-logo-mark.png` | 原 `jalen-logo.png` 约 385KB，页头页脚各拉一次 | 标志约 15KB |
| 登录页不挂上传/选择器/图表脚本 | 登录不需要这些后台资源 | 少几次 CSS/JS |
| `EnsuresPublicAssets` 进程内短路 | mtime 已对齐后同 worker 不再扫盘 | php-fpm / serve worker 更稳 |

## 本地开发注意

| 项 | 说明 |
|----|------|
| `APP_DEBUG=true` | 本地可开；会拖慢异常页与部分调试开销。无 debugbar/telescope 则影响次之 |
| 勿 `config:cache` | 热改配置请保持无缓存；清缓存：`composer run optimize-clear` |
| `php artisan serve` | Windows 内置服务器本身偏慢且单机排队；体感慢时优先对照「内核 handle_ms」而非只看浏览器 |
| Soft+Compact + 多 demo 模块 | 侧栏 Resource / 导航徽章多，列表页 HTML 大（二三百 KB）属正常 |
| 改包内 CSS/JS | 走 `publish-jalen-assets`；boot 已有 mtime 短路，不必每次全量 publish |

## 上线必做

```bash
composer install --no-dev --optimize-autoloader
composer run optimize-prod
# 等价：config:cache + route:cache + view:cache + filament:optimize
```

| 项 | 说明 |
|----|------|
| `APP_DEBUG=false` | 生产必须 |
| `APP_ENV=production` | 生产必须 |
| Session / Cache | 多机用 `redis`；单机 `file` 可接受 |
| Web 服务器 | Nginx/Caddy + php-fpm（或 Octane），不要用 `artisan serve` 对外 |
| OPcache | php-fpm 开启；校验 `opcache.validate_timestamps=0`（发版再 reload） |
| 队列 | `QUEUE_CONNECTION=redis`/`database` + 常驻 worker，避免同步重活挡请求 |

改 `.env` 后若已缓存配置：`composer run optimize-clear` 再 `composer run optimize-prod`。
