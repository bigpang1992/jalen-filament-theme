# Jalen Filament Starter

开箱即用的 **Laravel 12 + Filament 5** 后台：内置 **Jalen 主题**与 **Foundation**（仪表盘、会员、RBAC、站点设置、组件库、Filament 文档浏览器），并附带轻量公共前台页。

主题与 Foundation 库代码在 [`packages/jalen-filament-theme/`](packages/jalen-filament-theme/)（Composer 包名 `jalen/filament-theme`）。仓库根目录是完整可运行的 Laravel 应用；克隆后按下文部署即可。

> **演示 `.env` 刻意入库并保持 git 跟踪**（MySQL、`APP_KEY`、默认后台路径与管理员口令）。`.gitignore` **不**忽略根目录 `.env`。仅用于本地/演示；**上线必须**更换数据库口令、`APP_KEY`、管理员密码、`ADMIN_PATH` 等，勿把生产机密写回仓库。

---

## 环境要求

| 项 | 要求 |
|----|------|
| PHP | **8.3+**（`composer.json` 约束 `^8.3`） |
| PHP 扩展 | `pdo_mysql`、`mbstring`、`openssl`、`tokenizer`、`xml`、`curl`、`zip`、`gd`（**图形验证码 mews/captcha 依赖 gd**）、`fileinfo`（推荐） |
| Composer | 2.x |
| 数据库 | **MySQL 8**（或兼容的 MariaDB）；**默认连接为 MySQL**（见 `config/database.php` 与 `.env` 的 `DB_CONNECTION=mysql`） |
| Node / npm | **一般不需要**。Filament 与 Jalen 静态资源通过 `php artisan filament:assets` 与 `vendor:publish --tag=jalen-assets` 发布到 `public/`，无强制前端构建步骤 |

---

## 获取代码

```bash
git clone https://github.com/bigpang1992/jalen-filament-theme.git
cd jalen-filament-theme
```

---

## 准备 MySQL 数据库

在 MySQL 中创建库与用户（示例与 `.env.example` 默认库名一致）：

```sql
CREATE DATABASE jalen_filament CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 示例：专用账号（生产请使用强口令，勿用 root）
CREATE USER 'jalen'@'127.0.0.1' IDENTIFIED BY '你的强口令';
GRANT ALL PRIVILEGES ON jalen_filament.* TO 'jalen'@'127.0.0.1';
FLUSH PRIVILEGES;
```

本地演示可暂用 `root` / 本机口令，与 `.env` 中 `DB_USERNAME`、`DB_PASSWORD` 保持一致。

---

## 配置 `.env`

若仓库内已有演示 `.env`，克隆后可直接使用；否则：

```bash
cp .env.example .env   # Windows: copy .env.example .env
php artisan key:generate
```

### 应用与 URL

| 变量 | 说明 |
|------|------|
| `APP_KEY` | 应用加密密钥；无有效 key 时执行 `php artisan key:generate` |
| `APP_URL` | 站点根 URL。本地示例：`http://127.0.0.1:8002`；生产改为 `https://你的域名` |
| `APP_ENV` | 本地 `local`；生产 `production` |
| `APP_DEBUG` | 本地可 `true`；**生产必须 `false`** |

### 数据库（默认 MySQL）

| 变量 | 说明 |
|------|------|
| `DB_CONNECTION` | **`mysql`**（默认，勿误以为 sqlite） |
| `DB_HOST` | 例：`127.0.0.1` |
| `DB_PORT` | 默认 `3306` |
| `DB_DATABASE` | 例：`jalen_filament` |
| `DB_USERNAME` / `DB_PASSWORD` | 与上节创建的账号一致 |

会话、缓存、队列默认使用 **database** 驱动（`SESSION_DRIVER`、`CACHE_STORE`、`QUEUE_CONNECTION`），首次 `migrate` 会建好相关表。

### 后台路径

| 变量 | 说明 |
|------|------|
| `ADMIN_PATH` | Filament Panel 的 URL 路径段，**默认 `j7p3w8`**。后台入口为 `/{ADMIN_PATH}`，**不是**固定 `/admin`；可按环境改成不易猜测的路径 |

### 开箱管理员（仅首次 migrate 且不存在该用户时创建）

| 变量 | 说明 |
|------|------|
| `JALEN_FOUNDATION_ADMIN_USERNAME` | 默认 `admin` |
| `JALEN_FOUNDATION_ADMIN_PASSWORD` | 演示口令 `Jl@9kW!4nPx7mQr`（不含 `#`，避免 Dotenv 注释截断） |

登录用户名：`admin`；密码与上项一致（上线后请在后台或数据库中立即修改）。

### 安全与验证码（可选调参）

包内已合并 `security`、`captcha` 配置；`composer run setup` 会发布 `config/jalen-foundation.php`、`config/security.php`、`config/captcha.php`（标签 `jalen-foundation-config`）。

| 变量 | 说明 |
|------|------|
| `ADMIN_ALLOWED_IPS` | 后台 IP 白名单，CIDR 逗号分隔；**留空不限制** |
| `CAPTCHA_DISABLE` | `true` 可关闭登录图形验证码（默认 `false`） |
| `SECURITY_LIMIT_*` | 登录 / 上传 / API 限流阈值（见 `.env.example`） |
| `SECURITY_HEADERS_ENABLED` / `SECURITY_HSTS_ENABLED` | 安全响应头；生产启用 HTTPS 后可考虑 `SECURITY_HSTS_ENABLED=true` |
| `SECURITY_BLOCK_SUSPICIOUS` | 可疑请求拦截（中间件已接入） |
| `TRUSTED_PROXIES` | 反代可信 IP：`*` 或逗号分隔；本地一般留空 |

**登录行为**：首次密码错误后，登录页会出现 **mews/captcha** 图形验证码。审计写入 `storage/logs/security.log`（`logging.channels.security`）。

包内另有通用能力（按需使用，无业务耦合）：`FilamentValidation`、`HtmlSanitizer`、`PasteHtmlEditor`、上传错误澄清中间件、`admin-layout-jalen.css`（全宽主内容边距）。

---

## 安装依赖与初始化

```bash
composer install
composer run setup
```

`composer run setup` 与根目录 `composer.json` 中定义一致，依次等价于：

1. 若不存在 `.env`，从 `.env.example` 复制（**不会**自动生成 `APP_KEY`，无 key 时请手动 `php artisan key:generate`）
2. `php artisan migrate --graceful` — 应用迁移 + 包内 Foundation 迁移（含管理员与 RBAC 基线）
3. `php artisan filament:assets` — Filament 核心 CSS/JS 到 `public/`
4. `php artisan vendor:publish --tag=jalen-assets --force` — Jalen 主题 CSS/JS/登录页资源等到 `public/`
5. `php artisan vendor:publish --tag=jalen-foundation-config --force` — 发布 Foundation / 安全 / 验证码配置到 `config/`

分步执行时，按上表顺序运行相同命令即可。

---

## 本地启动与访问

```bash
php artisan serve --host=127.0.0.1 --port=8002
```

本仓库文档与 `.env.example` 中本地端口惯例为 **8002**（避免与其它项目冲突）；可改端口，同时改 `APP_URL`。

| 项 | 地址 / 账号 |
|----|-------------|
| 前台首页 | `http://127.0.0.1:8002/` |
| 关于 | `http://127.0.0.1:8002/about` |
| 文档入口 | `http://127.0.0.1:8002/docs` |
| 后台（默认路径） | `http://127.0.0.1:8002/j7p3w8`（登录页一般为 `.../j7p3w8/login`，以实际路由为准） |
| 后台路径 | 由 `ADMIN_PATH` 决定，默认 **`j7p3w8`** |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx7mQr`（**上线必改**） |

首次 `migrate` 后会创建管理员并同步 Foundation 权限与菜单。侧栏典型包括：仪表盘、会员、权限管理（管理员/角色/权限点/菜单）、系统（站点设置/组件库/Filament 文档）。

轻量自检（服务已启动时）：

```bash
curl -s -o NUL -w "%{http_code}" http://127.0.0.1:8002/
curl -s -o NUL -w "%{http_code}" http://127.0.0.1:8002/j7p3w8/login
curl -s -o NUL -w "%{http_code}" http://127.0.0.1:8002/css/filament/jalen-style.css
curl -s -o NUL -w "%{http_code}" http://127.0.0.1:8002/css/filament/admin-layout-jalen.css
```

---

## 静态资源排查

登录页或后台无样式、404 的 CSS/JS 时，重新发布资源：

```bash
php artisan filament:assets
php artisan vendor:publish --tag=jalen-assets --force
```

预期文件示例：

- `public/css/filament/filament/app.css`（Filament）
- `public/css/filament/jalen-style.css`、`jalen-catalog.css`、`admin-login-jalen.css`、`admin-dashboard-jalen.css`、`admin-layout-jalen.css`
- `public/js/filament/admin-login-screensaver.js` 等

包启动时也会尝试同步部分资源（`EnsuresPublicAssets`），但新环境或 CI 部署仍建议显式执行上述命令。

---

## 生产 / 服务器部署

### 1. 代码与依赖

在服务器上拉取代码，安装 **不带 dev** 的依赖（按需）：

```bash
composer install --no-dev --optimize-autoloader
```

确保 PHP 8.3+ 与 MySQL 可用，并完成上文 **建库** 与 **`.env` 生产项**（`APP_DEBUG=false`、`APP_URL=https://...`、真实 `DB_*`、修改 `ADMIN_PATH` 与管理员相关变量）。

### 2. 初始化（与本地相同）

```bash
# 生产环境勿使用仓库内演示 .env；从 .env.example 复制后填生产值
php artisan key:generate   # 若 APP_KEY 为空
composer run setup
# 或等价分步：migrate → filament:assets → jalen-assets → jalen-foundation-config
```

### 3. Web 服务器

- **站点根目录（document root）必须指向 `public/`**，不要指向仓库根。
- 典型：Nginx `root /path/to/jalen-filament-theme/public;`，PHP-FPM 处理 `index.php`；Apache 使用 `public/.htaccess`。

### 4. 目录权限

运行 PHP 的用户需可写：

- `storage/`
- `bootstrap/cache/`

示例（Linux，用户按实际调整，如 `www-data`）：

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache
```

### 5. Laravel 优化（生产推荐）

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

更新 `.env` 或配置后，需重新执行上述缓存命令。

### 6. HTTPS 与安全习惯

- 全程 HTTPS；配合 `APP_URL` 与反向代理信任头（按需配置 `TrustProxies`）。
- **修改**默认管理员口令、`APP_KEY`、`DB_PASSWORD`、**非默认 `ADMIN_PATH`**。
- 可选：设置 `ADMIN_ALLOWED_IPS` 限制后台来源 IP。
- 登录失败会触发验证码与限流；确保 **php-gd** 已安装。

### 7. 队列与计划任务（按需）

`.env` 默认 `QUEUE_CONNECTION=database`。若使用需异步处理的邮件/队列任务，可运行：

```bash
php artisan queue:work
```

并使用进程管理（systemd、Supervisor 等）守护。本 Starter **未强制**自定义 `schedule` 任务；无定时需求则不必配置 cron。

### 8. 错误页

自定义 HTTP 错误视图位于 `resources/views/errors/`（404、403、419、429、500 等），部署后可通过故意访问不存在路由等方式抽检。

---

## 常见问题

| 现象 | 处理 |
|------|------|
| 管理员密码明明正确却登录失败 | `JALEN_FOUNDATION_ADMIN_PASSWORD` **仅在首次创建用户时生效**；库里已有 `admin` 时需后台改密、或跑 migrate 自愈（旧演示口令）、或手动重置；勿沿用带 `#` 的旧文档口令 |
| 验证码不显示或报错 | 安装并启用 PHP **gd** 扩展；`CAPTCHA_DISABLE=false` 时首次输错密码后会显示验证码 |
| `php artisan migrate` 失败 | 确认 MySQL 已启动、`DB_*` 正确、库已创建、账号有权限；字符集建议 `utf8mb4` |
| SQLSTATE 连接拒绝 / Access denied | 核对 `DB_HOST`（Docker/远程勿写错）、防火墙、用户 host（`'user'@'%'` vs `'user'@'127.0.0.1'`） |
| 登录页无样式 | 见上文「静态资源排查」 |
| 找不到后台 | 后台不是 `/admin`，而是 `/{ADMIN_PATH}`，默认 **`/j7p3w8`** |
| 误用 SQLite 作默认库 | 本项目**默认 MySQL**；SQLite 仅见下文「可选：SQLite」 |
| 表单报错显示 `validation.required` 等英文 key | 确认 `APP_LOCALE=zh_CN`，且存在 `lang/zh_CN/validation.php`（本仓库已内置）；改语言包后执行 `php artisan config:clear` |

---

## 开发说明

### 目录结构（简要）

| 路径 | 角色 |
|------|------|
| `app/` | `AdminPanelProvider`、username 登录页等 |
| `resources/views/front/` | 公共前台 Blade |
| `resources/views/errors/` | HTTP 错误页 |
| `public/css/filament/` | Filament + Jalen 已发布样式 |
| `packages/jalen-filament-theme/` | 主题、Foundation、包内迁移与资源 |
| `docs/filament/5.x/` | Filament 文档离线最小桩 |

认证：Filament 使用 `admin` guard 与 Foundation `AdminUser`；前台页默认不鉴权。

### 组件库与 Filament 文档

| 内容 | 路径 / 命令 |
|------|-------------|
| 主题 / Foundation / 组件实现 | `packages/jalen-filament-theme/` |
| 离线文档最小桩 | `docs/filament/5.x/` |
| 从官方同步完整文档 | `php artisan filament:docs:sync` |

### 给 AI / Agent

Clone 后 Cursor 会加载 [`.cursor/rules/`](.cursor/rules/) 与 [`.cursor/skills/`](.cursor/skills/)（如 `start-local-jalen-starter`、`zh-commit`）。总览见 [`AGENTS.md`](AGENTS.md)。

### 作为库接入已有 Laravel 项目

```bash
composer require jalen/filament-theme
php artisan vendor:publish --tag=jalen-assets
php artisan vendor:publish --tag=jalen-foundation-config
php artisan filament:assets
php artisan migrate
```

仅覆盖安全/验证码配置时可使用：`php artisan vendor:publish --tag=jalen-security-config`。

Panel 注册示例见 [`packages/jalen-filament-theme/stubs/panel-provider.stub.php`](packages/jalen-filament-theme/stubs/panel-provider.stub.php)。

### 可选：SQLite（非默认）

无 MySQL 的**本地临时**场景可改 `.env`：

```dotenv
DB_CONNECTION=sqlite
# DB_DATABASE 缺省时为 database/database.sqlite（见 config/database.php）
```

创建库文件后迁移：

```bash
# Linux/macOS
touch database/database.sqlite
php artisan migrate
```

**这不改变项目默认选型：生产与文档主线仍以 MySQL 为准。**

---

## License

MIT