# Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台：内置 **Jalen 主题**与 **Foundation**（仪表盘、RBAC、站点设置、组件库、Filament 文档浏览器）。

主题与 Foundation 库代码在 [`packages/jalen-filament-theme/`](packages/jalen-filament-theme/)（Composer 包名 `jalen/filament-theme`）。

## 快速开始

环境：**PHP 8.3+**、Composer、SQLite（默认）。

```bash
git clone https://github.com/bigpang1992/jalen-filament-theme.git
cd jalen-filament-theme
composer install
copy .env.example .env          # Windows；Linux/macOS: cp .env.example .env
php artisan key:generate
composer run setup
php artisan serve --host=127.0.0.1 --port=8002
```

`composer run setup` 会创建 SQLite、`migrate` 并发布主题静态资源。

### 默认后台

| 项 | 值 |
|----|-----|
| 地址 | http://127.0.0.1:8002/admin |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx#7mQr` |

首次 `migrate` 会创建管理员并同步 Foundation 权限/菜单。登录后可见：仪表盘、RBAC、站点设置、组件库、Filament 文档。

### 组件库与文档

| 内容 | 路径 |
|------|------|
| 主题 / Foundation / 组件实现 | `packages/jalen-filament-theme/` |
| 离线文档最小桩 | `docs/filament/5.x/`（overview 可开） |
| 完整同步官方文档 | `php artisan filament:docs:sync` |
| 发布后的 CSS | `public/css/filament/jalen-*.css` |

### 给 AI / Agent

Clone 后 Cursor 等编辑器会加载 [`.cursor/rules/`](.cursor/rules/) 与 [`.cursor/skills/`](.cursor/skills/)（`start-local-jalen-starter`、`zh-commit`）。总览见 [`AGENTS.md`](AGENTS.md)。

### MySQL（可选）

`.env` 改为 `DB_CONNECTION=mysql` 并填写库名账号后执行 `php artisan migrate`。

## 作为库接入已有项目

```bash
composer require jalen/filament-theme
php artisan vendor:publish --tag=jalen-assets
php artisan vendor:publish --tag=jalen-foundation-config
php artisan migrate
```

Panel 示例见 [`packages/jalen-filament-theme/stubs/panel-provider.stub.php`](packages/jalen-filament-theme/stubs/panel-provider.stub.php)。

## License

MIT
