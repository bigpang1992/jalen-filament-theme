# Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台：内置 **Jalen 主题**与 **Foundation**（仪表盘、会员、RBAC、站点设置、组件库、Filament 文档浏览器），并附带轻量公共前台页。

主题与 Foundation 库代码在 [`packages/jalen-filament-theme/`](packages/jalen-filament-theme/)（Composer 包名 `jalen/filament-theme`）。

## 快速开始

环境：**PHP 8.3+**、Composer、SQLite（默认）。

```bash
git clone https://github.com/bigpang1992/jalen-filament-theme.git
cd jalen-filament-theme
composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002
```

**演示环境已带 `.env`**（sqlite、已生成 `APP_KEY`、开箱管理员默认口令）。上线必改密码与密钥。若本地没有 `.env`，`composer run setup` 会从 `.env.example` 复制。

`composer run setup` 会：创建 SQLite → `migrate` → **`filament:assets`** → **`vendor:publish --tag=jalen-assets`** → 发布 Foundation 配置。

若登录页或后台无样式，请重新执行：

```bash
php artisan filament:assets
php artisan vendor:publish --tag=jalen-assets --force
```

### 访问地址

| 项 | 地址 |
|----|------|
| 前台首页 | http://127.0.0.1:8002/ |
| 关于 / 文档入口 | http://127.0.0.1:8002/about 、 `/docs` |
| 后台 | http://127.0.0.1:8002/admin |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx#7mQr`（上线必改） |

首次 `migrate` 会创建管理员并同步 Foundation 权限/菜单。侧栏含：仪表盘、会员、权限管理（管理员/角色/权限点/菜单）、系统（站点设置/组件库/Filament 文档）。

### 组件库与文档

| 内容 | 路径 |
|------|------|
| 主题 / Foundation / 组件实现 | `packages/jalen-filament-theme/` |
| 离线文档最小桩 | `docs/filament/5.x/`（overview 可开） |
| 完整同步官方文档 | `php artisan filament:docs:sync` |
| 发布后的 CSS | `public/css/filament/jalen-*.css`、`admin-login-jalen.css`、`filament/app.css` |

### 给 AI / Agent

Clone 后 Cursor 等编辑器会加载 [`.cursor/rules/`](.cursor/rules/) 与 [`.cursor/skills/`](.cursor/skills/)（`start-local-jalen-starter`、`zh-commit`）。前台约定见 `front-blade.mdc`。总览见 [`AGENTS.md`](AGENTS.md)。

### MySQL（可选）

`.env` 改为 `DB_CONNECTION=mysql` 并填写库名账号后执行 `php artisan migrate`。

## 作为库接入已有项目

```bash
composer require jalen/filament-theme
php artisan vendor:publish --tag=jalen-assets
php artisan vendor:publish --tag=jalen-foundation-config
php artisan filament:assets
php artisan migrate
```

Panel 示例见 [`packages/jalen-filament-theme/stubs/panel-provider.stub.php`](packages/jalen-filament-theme/stubs/panel-provider.stub.php)。

## License

MIT
