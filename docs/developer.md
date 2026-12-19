# 开发与部署说明

本文给会编程的维护者，以及替使用者操作本仓库的 AI 助手。不会编程的使用者请只看仓库根目录的 [README.md](../README.md)。

开箱即用的 **Laravel 12 + Filament 5** 后台：内置 **Jalen 主题**与 **Foundation**（仪表盘、会员、RBAC、站点设置、组件库、Filament 文档浏览器），并附带轻量公共前台页。

主题与 Foundation 库代码在 [`packages/jalen-filament-theme/`](../packages/jalen-filament-theme/)（Composer 包名 `jalen/filament-theme`）。仓库根目录是完整可运行的 Laravel 应用。

> **演示 `.env` 刻意入库并保持 git 跟踪**（MySQL、`APP_KEY`、默认后台路径与管理员口令）。`.gitignore` **不**忽略根目录 `.env`。仅用于本地/演示；**上线必须**更换数据库口令、`APP_KEY`、管理员密码、`ADMIN_PATH` 等，勿把生产机密写回仓库。`APP_ENV=production` 时若仍是演示 `APP_KEY`，网站会直接拒绝启动；上线前跑 `php artisan jalen:doctor`。

## 给 AI 的技术提示词（使用者请改用根目录 README 里的白话提示词）

打开本仓库对话，选一条复制。把提示词里的【】换成你的环境。Agent 应先读根目录 [`AGENTS.md`](../AGENTS.md) 与 [`.cursor/rules/`](../.cursor/rules/)，再动手。

### 1. 本地跑起来

```text
你在仓库 jalen-filament-theme（Laravel 12 + Filament 5 Starter）工作。请把本站在本地跑起来并验收。

先读 AGENTS.md、.cursor/rules/00-agent-gate.mdc、.cursor/skills/start-local-jalen-starter/SKILL.md。

环境：
- PHP 必须 8.3+（Windows 勿用系统自带 8.2 跑 php / composer；常见路径 C:\phpEnv\php\php-8.3）
- 数据库默认 MySQL，连接信息以仓库内演示 .env 为准；勿 git rm --cached .env
- 端口 8002；后台不是 /admin，而是 /{ADMIN_PATH}，默认 /j7p3w8

步骤：
1. composer install
2. composer run setup
3. php artisan storage:link
4. php artisan serve --host=127.0.0.1 --port=8002（常驻用后台进程，Windows 禁止 Start-Process 脱离会话）
5. 按技能做 curl 冒烟：/ 、/css/front.css 、/{ADMIN_PATH}/login 、jalen-style.css 等为 200
6. 前台 HTML 不含 Tailwind CDN / Google Fonts

访问：
- 前台 http://127.0.0.1:8002/
- AI 工作流 http://127.0.0.1:8002/zh_CN/ai
- 模板 http://127.0.0.1:8002/zh_CN/templates
- 后台登录 http://127.0.0.1:8002/j7p3w8/login
- 账号 admin / Jl@9kW!4nPx7mQr（上线必改）

约束：最小 diff；不要 git commit（除非我要求）；不要把生产密钥写入仓库。
回报：各验收 URL 的状态码、后台路径、若失败则原因与已做处理。
```

跑起来之后，打开 [http://127.0.0.1:8002/zh_CN/ai](http://127.0.0.1:8002/zh_CN/ai) 选模板并复制改站提示词。

### 2. 部署到服务器

```text
你在仓库 jalen-filament-theme 工作。请按 docs/deployment.md 把本站部署到生产服务器并验收。

我的环境（没有的项先问我，不要猜生产口令）：
- 系统 / 面板：【例如 Ubuntu 22.04 或 宝塔】
- 域名：【https://example.com】
- 站点目录：【/www/wwwroot/jalen-filament】
- PHP：必须 8.3+，扩展含 pdo_mysql、mbstring、openssl、tokenizer、xml、curl、zip、gd、fileinfo
- MySQL：库名 / 用户【填写】；口令由我提供或你生成后只写进服务器 .env，禁止写回 git

硬约束：
- Web 根目录必须指向 public/，不要指到仓库根
- 后台路径用 ADMIN_PATH，默认演示值 j7p3w8；生产改成不易猜的路径
- 生产必须：APP_ENV=production、APP_DEBUG=false、新的 APP_KEY、新的数据库口令、新的管理员口令
- 演示 .env 可作起点，但禁止把生产机密提交进仓库；禁止 git rm --cached .env
- composer install --no-dev；migrate；filament:assets；vendor:publish --tag=jalen-assets --force；storage:link
- 权限只把 storage、bootstrap/cache、public/uploads 交给 Web 用户
- 上线前跑 php artisan jalen:doctor，FAIL 必须处理完
- 日常更新走仓库根 update.sh（先改脚本顶部 APP_DIR / PHP / SITE_URL）

验收：
- https://【域名】/ 与 /css/front.css 为 200，页面有布局样式，HTML 无未授权 CDN
- https://【域名】/{ADMIN_PATH}/login 为 200，后台 CSS/JS 为 200
- jalen:doctor 通过
回报：站点 URL、后台路径、doctor 结果、未完成项。不要 git commit，除非我要求。
```

### 3. 站点已在跑：改成你的

启动后优先打开 `/zh_CN/templates` 看预览，在模板详情复制配套提示词（源文件在 `resources/ai-prompts/`）。没有特定行业时，可用下面三条；完整说明见 `/zh_CN/ai`。

**改品牌**

```text
你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）把演示站改成我的品牌表达。

目标品牌名：【填写你的品牌】；一句话定位：【填写】。
改动范围：
- 前台首页 / 关于文案对齐品牌语气（resources/views/front/）
- 样式仍用 public/css/front.css（jf-）；禁止外链 CDN / Google Fonts
- 站点名与 Logo 优先走 SiteSetting / 内容管理，不要写死旧演示名
- 不要改 ADMIN_PATH、不要动主题包登录皮肤，除非我明确要求
- 最小 diff；不要 git commit

验收：curl /、/about、css/front.css 为 200；无未授权 CDN；浏览器首屏品牌可读；php -l 触及 PHP。
```

**加前台页**

```text
你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）新增一页公共前台。

目标：新增「案例」页（可改文案），路由 /cases，导航可点进。
约束：
- 视图 resources/views/front/cases.blade.php，继承 front.layouts.app
- 样式只用本地 public/css/front.css（jf- 前缀）；禁止 Tailwind CDN / Google Fonts
- routes/web.php 挂 front.cases；布局导航加链接
- 品牌用 $siteName / SiteSetting；内容管理入口用 config('jalen-foundation.admin_path')
- 最小 diff；不要 git commit

验收：curl /cases 与 css/front.css 为 200；HTML 无未授权 CDN；浏览器有布局；触及 PHP 则 php -l。
```

**加后台 Resource**

```text
你在仓库 jalen-filament-theme 工作。请按本仓「AI 快速开发」工作流（/ai）新增一个业务 Resource。

目标：在应用壳增加「案例 Case」CRUD（标题、摘要、封面图、是否发布），挂到 admin Panel，菜单可见。
约束：
- Resource 放 app/Filament/Resources/（本站业务，不进主题包）
- 图片字段用主题 ImageUpload::style(...) + AdminUpload::applyImageLimits；勿叠 ->avatar()
- 权限按 Foundation 惯例注册；最小 diff；不要大重构后台；不要 git commit
- 前台列表可后补；本次先打通后台 CRUD

验收：php -l 触及 PHP；登录内容管理可打开列表/新建；上传缩略图正常则更好。
```

---

## 能力总览

| 模块 | 内容 |
|------|------|
| 主题 | Jalen 配色 / 按钮契约 / 表单与筛选布局 / 登录页插画与屏保 / 暗色 / `prefers-reduced-motion` |
| RBAC | 管理员、角色、权限点（中英文名）、菜单；Resource 页面、内置动作与自定义 Action 统一按 `{模块}.view/create/update/delete` 鉴权 |
| 账号安全 | username 登录、失败后图形验证码（按 IP + 用户名记在缓存）、双维度限流、初始口令强制改密、TOTP 两步验证 + 恢复码、IP 白名单 |
| 审计 | 登录 / 限流 / 后台增删改（字段名，不含值）写 `storage/logs/security.log` |
| 系统页 | 仪表盘、站点设置（Logo、前台公告条、前台维护模式）、安全概览、运维状态（队列 / 失败任务 / 计划任务）、AI 设置（BYOK + 7 天用量）、组件库、Filament 离线文档 |
| 上传 | `ImageUpload` 缩略图卡 + 大图预览；>200KB 缩边转 webp，≤200KB 无损剥离 EXIF/GPS |
| 前台 | 6 种语言（含 RTL）、canonical / hreflang / OG、`/sitemap.xml`、模板页、维护页；只用本地 CSS（CSP `'self'`） |
| 演示模块 | 商店 / 人力资源 / 项目 / 博客（filamentphp/demo 精简版）；`JALEN_DEMO_MODULES=false` 隐藏，`php artisan jalen:demo:strip --force` 删代码 |
| 运维命令 | `jalen:doctor`、`jalen:admin:reset-password`、`jalen:assets:check`、`filament:docs:sync` |

截图说明：仓库不附截图文件（避免二进制膨胀）。本地 `composer run setup` 后打开 `/{ADMIN_PATH}` 即可看到同样界面；需要放进 PR / 文档时，建议截「登录页」「仪表盘」「组件库」「站点设置」四张，存到 `docs/images/`。

更新记录见 [CHANGELOG.md](../CHANGELOG.md)。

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

登录用户名：`admin`；密码与上项一致（上线后请在后台个人资料页立即修改）。

本地与演示（`APP_ENV` 不是 `production`，且未设置 `SECURITY_FORCE_INITIAL_PASSWORD_CHANGE`）**不会**因为仍使用该初始口令而拦截登录，文档中的账号可直接进后台。`APP_ENV=production` 时默认开启强制改密：若当前管理员口令仍等于开箱初始值，登录后只能停留在个人资料页，直到改成其他密码；登出始终可用。非生产可显式 `SECURITY_FORCE_INITIAL_PASSWORD_CHANGE=true` 打开，生产确认已改口令后可设 `false` 关闭。检测使用 `Hash::check` 对照 `AdminCredentials::INITIAL_PASSWORD`，结果缓存在会话中，不新增数据库字段。

### 安全与验证码（可选调参）

包内已合并 `security`、`captcha` 配置；仓库根已自带 `config/jalen-foundation.php`、`config/security.php`、`config/captcha.php`，`composer run setup` 只在缺失时发布（标签 `jalen-foundation-config`，不带 `--force`，不会覆盖本项目改过的配置）。

| 变量 | 说明 |
|------|------|
| `ADMIN_ALLOWED_IPS` | 后台 IP 白名单，CIDR 逗号分隔；**留空不限制** |
| `CAPTCHA_DISABLE` | `true` 可关闭登录图形验证码（默认 `false`） |
| `SECURITY_LIMIT_*` | 登录 / 上传 / API 限流阈值（见 `.env.example`） |
| `SECURITY_HEADERS_ENABLED` / `SECURITY_HSTS_ENABLED` | 安全响应头；生产启用 HTTPS 后可考虑 `SECURITY_HSTS_ENABLED=true` |
| `SECURITY_BLOCK_SUSPICIOUS` | 可疑请求拦截（中间件已接入） |
| `TRUSTED_PROXIES` | 反代可信 IP：`*` 或逗号分隔；本地一般留空。生产只填真实反代，不要随意 `*` |
| `SECURITY_FORCE_INITIAL_PASSWORD_CHANGE` | 未设置时，仅 `APP_ENV=production` 强制改掉开箱初始口令；`true` / `false` 可覆盖 |
| `SECURITY_BLOCK_SCRIPT_UA` | `true` 时额外拦 curl / python-requests 等脚本 UA（默认只拦 sqlmap、nikto 等扫描器） |
| `SECURITY_AUDIT_MODEL_CHANGES` | 后台增删改写审计日志（默认 `true`） |
| `SECURITY_LIMIT_CAPTCHA_PER_MINUTE` | 验证码图片每 IP 每分钟上限（默认 30） |
| `ADMIN_MFA_ENABLED` / `ADMIN_MFA_REQUIRED` | TOTP 两步验证：默认可选绑定；生产建议 `ADMIN_MFA_REQUIRED=true` |
| `JALEN_AI_REQUIRE_HTTPS` / `JALEN_AI_ALLOW_PRIVATE_HOSTS` | AI Base URL 防 SSRF；留空时 production 强制 HTTPS 且禁内网地址，本地放开（便于 Ollama） |
| `JALEN_AUTO_SYNC_ASSETS` | 启动时同步包内静态资源到 `public/`；留空时仅非 production 开启 |
| `JALEN_DEMO_MODULES` | 演示模块开关（默认 `true`） |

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
3. `php artisan db:seed --force` — 演示模块数据（商店 / 人力资源 / 项目 / 博客）；已有数据会跳过，`JALEN_DEMO_MODULES=false` 时不灌
4. `php artisan filament:assets` — Filament 核心 CSS/JS 到 `public/`
5. `php artisan vendor:publish --tag=jalen-assets --force` — Jalen 主题 CSS/JS/登录页资源等到 `public/`
6. `php artisan vendor:publish --tag=jalen-foundation-config` — 缺失时发布 Foundation / 安全 / 验证码配置到 `config/`（不覆盖）

分步执行时，按上表顺序运行相同命令即可。

头像与站点 Logo 走 `public` disk，初始化后另执行 `php artisan storage:link`（`composer run setup` 不含这一步）。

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
| 前台文档入口 | `http://127.0.0.1:8002/docs`（Starter 说明：启动、后台路径、组件库） |
| 后台 Filament 文档 | `http://127.0.0.1:8002/j7p3w8/filament-docs`（登录后；正文目录默认是桩，见下文） |
| 后台（默认路径） | `http://127.0.0.1:8002/j7p3w8`（登录页一般为 `.../j7p3w8/login`，以实际路由为准） |
| 后台路径 | 由 `ADMIN_PATH` 决定，默认 **`j7p3w8`** |
| 用户名 | `admin` |
| 密码 | `Jl@9kW!4nPx7mQr`（**上线必改**） |

首次 `migrate` 后会创建管理员并同步 Foundation 权限与菜单。侧栏典型包括：仪表盘、会员、权限管理（管理员/角色/权限点/菜单）、系统（站点设置 / 安全概览 / 组件库 / Filament 文档）。安全概览为只读页（`/{ADMIN_PATH}/security-overview`），需权限 `settings.manage`，展示限流摘要、IP 白名单是否启用、验证码开关和安全日志尾部。「会员」是可点开的骨架演示（昵称 / 邮箱 / 密码），字段边界见下文 Foundation 能力表。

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

完整手册（Nginx、宝塔、检查清单、排障）：**[deployment.md](deployment.md)**。  
本地慢 / 上线加速：**[performance.md](performance.md)**（含 `composer run optimize-prod`）。

日常更新脚本（从 TimeVip 适配）：仓库根 **[update.sh](update.sh)**。上线前改脚本顶部的 `APP_DIR` / `PHP` / `SITE_URL` 等；服务器可用薄包装：

```bash
#!/usr/bin/env bash
exec /www/wwwroot/jalen-filament/update.sh "$@"
```

```bash
bash /update.sh
```

脚本会：暂存本机 `.env` → `git fetch` + `reset --hard` → 还原 `.env` → `composer install --no-dev` → 权限（只把 `storage` / `bootstrap/cache` 交给 Web 用户）→ `artisan down` + `migrate` → `filament:assets` + `jalen-assets` → 缓存优化 → `artisan up` → 重载 PHP-FPM/Nginx → `jalen:doctor` + HTTP 冒烟。细节见 [`deployment.md`](deployment.md)。

### 要点摘要

- **站点根必须指向 `public/`**
- PHP **8.3+** + MySQL；生产 `.env` 勿沿用演示 `APP_KEY` / 口令 / `ADMIN_PATH`
- 首次：`composer install --no-dev` → 填 `.env` → `migrate` → `filament:assets` → `jalen-assets` → `storage:link` → `config/route/view:cache` + `filament:optimize`
- 可写：`storage/`、`bootstrap/cache/`；`.env` 建议 `640`
- HTTPS 后可开 `SECURITY_HSTS_ENABLED`；验证码需 **php-gd**
- 队列按需：`QUEUE_CONNECTION=database` 时再挂 `queue:work`；无 schedule 则不必 cron

错误页：`resources/views/errors/`（404、403、419、429、500 等）。

---

## 常见问题

| 现象 | 处理 |
|------|------|
| 管理员密码明明正确却登录失败 | `JALEN_FOUNDATION_ADMIN_PASSWORD` **仅在首次创建用户时生效**；库里已有 `admin` 时用 `php artisan jalen:admin:reset-password admin` 重置（不带 `--password` 会生成随机强口令）；勿沿用带 `#` 的旧文档口令 |
| 丢了两步验证手机且无恢复码 | `php artisan jalen:admin:reset-password admin --disable-mfa` |
| 交付业务项目，不要演示模块 | `.env` 设 `JALEN_DEMO_MODULES=false`（只隐藏），或 `php artisan jalen:demo:strip`（预览）→ `--force`（删代码） |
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
| `docs/filament/5.x/` | Filament 离线文档目录。仓库默认是桩；全文用 `php artisan filament:docs:sync` |

认证：Filament 使用 `admin` guard 与 Foundation `AdminUser`；前台页默认不鉴权。

### Filament 离线文档

`docs/filament/5.x/` **默认是桩**：`introduction/overview.md` 加一行 `llms.txt`，用来打开后台「Filament 文档」页。完整正文要等下面的同步命令写入该目录。

全文在项目根执行（写入并覆盖该目录）：

```bash
php artisan filament:docs:sync
```

| 入口 | 内容 |
|------|------|
| 后台 `/{ADMIN_PATH}/filament-docs` | 登录后的离线浏览器（`FilamentDocs`，权限 `filament_docs.view`）。读 `docs/filament/5.x`。仓库自带的桩含 `llms.txt`，目录里只有 Overview 一篇，正文写明同步命令。执行 sync 后按完整目录浏览。缺少 `llms.txt` 时页面显示「尚未同步」。样式为 `public/css/filament/filament-docs.css`（随 `jalen-assets` 发布）。 |
| 前台 `/docs` | Starter 说明页：`routes/web.php` → `resources/views/front/docs.blade.php`。内容是启动方式、后台路径、组件库入口。 |

主题与 Foundation 实现仍在 `packages/jalen-filament-theme/`。

### Foundation 能力（`withFoundation()`）

| 能力 | 边界 |
|------|------|
| 仪表盘、站点设置、组件库 | 随插件注册 |
| RBAC | 管理员 / 角色 / 权限点 / 菜单，含基线菜单与权限 |
| Filament 文档页 | 读 `docs/filament/5.x`；默认是桩 |
| 会员 `UserResource` | **骨架 / 可演示**。只覆盖前台用户的昵称、邮箱、密码。模型默认 `App\Models\User`（`users` 表），可用 `jalen-foundation.front_user_model` 或 `FoundationConfig::$frontUserModel` 替换；类不存在则不注册。侧栏「会员」来自菜单基线，便于点开演示，不含电商、等级、品牌等业务字段 |

### 给 AI / Agent

可复制的技术提示词见文首。面向不会编程使用者的白话提示词见根目录 README。Clone 后各主流 AI 编辑器可读同一套约定：

- **总览**：[`AGENTS.md`](../AGENTS.md)（另有 `CLAUDE.md` / `CODEBUDDY.md` 入口）
- **真源**：[`.cursor/rules/`](../.cursor/rules/) 与 [`.cursor/skills/`](../.cursor/skills/)
- **镜像**：`.trae/`、`.codebuddy/`、`.qoder/`、`.dsh/`、`.agents/`、`.claude/`（改真源后 `composer sync-ai`）
- **矩阵与中英文版目录**：[`ai-tooling.md`](ai-tooling.md)
- **模板提示词**：`resources/ai-prompts/`；站点起来后也可在 `/zh_CN/ai`、`/zh_CN/templates` 复制

技能示例：`start-local-jalen-starter`、`publish-jalen-assets`、`zh-commit`。

### 作为库接入已有 Laravel 项目

宿主需要 **Laravel 12 + 已有 Filament 5 Panel**、PHP **8.3+**、扩展 `gd`（验证码）与 `fileinfo`。`composer require jalen/filament-theme` 会带上 `filament/filament` ^5、`intervention/image`、`mews/captcha`、`alareqi/filament-tree`。

```bash
composer require jalen/filament-theme
php artisan vendor:publish --tag=jalen-assets --force
php artisan filament:assets
php artisan storage:link
```

只要主题、不要 Foundation 时，到此即可，并在 Panel 上注册插件（**不要**调用 `withFoundation()`）。需要仪表盘 / RBAC / 系统页时再发布配置并迁移：

```bash
php artisan vendor:publish --tag=jalen-foundation-config
php artisan migrate
```

只覆盖安全与验证码配置：`php artisan vendor:publish --tag=jalen-security-config`。服务启动时 `EnsuresPublicAssets::sync()` 也会尝试同步 CSS/JS；新环境、CI、生产仍要显式 `jalen-assets` 与 `filament:assets`。

片段见 [`packages/jalen-filament-theme/stubs/panel-provider.stub.php`](../packages/jalen-filament-theme/stubs/panel-provider.stub.php)（stub 不含 `withFoundation()`）。

#### 1. `JalenStyleTheme`

在 `PanelProvider` 里挂上主题插件：

```php
use Jalen\FilamentTheme\FormLayout;
use Jalen\FilamentTheme\JalenStyleTheme;
use Jalen\FilamentTheme\TableFiltersDisplay;

$panel->plugin(
    JalenStyleTheme::make()
        ->brandTagline('管理后台')
        ->dcatTheme('indigo')
        ->filtersDisplay(TableFiltersDisplay::RightSide)
        ->formLayout(FormLayout::Block),
);
```

`image-lightbox`（缩略图卡与大图预览）由该插件注册到 `PanelsRenderHook::BODY_END`，布局里不用再引一次。未注册插件时，`ImageUpload` 缩略图会空白。

#### 2. `withFoundation()`

要 Foundation 时，在 `panel()` 里、`->plugin()` 之前设置 guard，并链式打开：

```php
use Jalen\FilamentTheme\Foundation\FoundationConfig;

FoundationConfig::$guard = 'admin';

$panel
    ->authGuard('admin')
    ->path((string) config('jalen-foundation.admin_path', 'j7p3w8'))
    ->plugin(
        JalenStyleTheme::make()
            ->brandTagline('管理后台')
            ->filtersDisplay(TableFiltersDisplay::RightSide)
            ->formLayout(FormLayout::Block)
            ->withFoundation(),
    );
```

`config/auth.php` 增加 `admin` guard，provider 指向 `Jalen\FilamentTheme\Foundation\Models\AdminUser`。后台路径用环境变量 `ADMIN_PATH`（默认 `j7p3w8`）。

#### 3. 必须有的中间件（`bootstrap/app.php`）

包不会改宿主的 `bootstrap/app.php`。与本仓库一致，在 `withMiddleware` 中一行注册：

```php
use Jalen\FilamentTheme\Http\JalenMiddleware;

->withMiddleware(function (Middleware $middleware): void {
    JalenMiddleware::register($middleware);
})
```

等价于：按 `TRUSTED_PROXIES` 设置可信代理、全局追加 `SecurityHeaders` / `GuardAdminAccess`、`web` 组前置 `ThrottleCaptchaRequests` / `BlockSuspiciousRequests` / `ClarifyLivewireUploadErrors`。

| 中间件 | 作用 |
|--------|------|
| `SecurityHeaders` | 安全响应头（全局） |
| `GuardAdminAccess` | `ADMIN_ALLOWED_IPS` 为空则放行；有白名单时拦后台与对应 Livewire 请求（全局） |
| `ThrottleCaptchaRequests` | 验证码图片按 IP 限流（`web` 组） |
| `BlockSuspiciousRequests` | 可疑路径（按路径段 / 后缀匹配）与扫描器 UA 拦截（`web` 组）；额外路径走 `security.block.extra_paths` |
| `ClarifyLivewireUploadErrors` | 把 PHP 上传错误转成可读 422（`web` 组，覆盖 Livewire 上传路由） |

Panel 仍使用 Filament 自己的中间件栈（`EncryptCookies`、`StartSession`、`VerifyCsrfToken`、`Authenticate` 等）。主题会往面板栈追加 `NormalizeFilamentAssetPaths`，宿主不用再注册。Filament Panel 走面板栈；上表里挂在 `web` 组的两条作用在 `web` 路由（含 Livewire 上传）。

#### 4. `AdminUpload` + `ImageUpload`

```php
use Filament\Forms\Components\FileUpload;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

AdminUpload::applyImageLimits(
    ImageUpload::style(
        FileUpload::make('avatar')->disk('public')->directory('avatars')->nullable(),
        ImageUpload::VARIANT_SQUARE // 封面用 VARIANT_COVER
    ),
    2048 // 期望上限 KB
);
```

`ImageUpload::style()` 负责上传 UI；外层 `AdminUpload::applyImageLimits()` 负责体积上限与压缩。不要再叠 `->avatar()`。文件在 `public` disk 上，必须先 `php artisan storage:link`，头像和站点 Logo 的 URL 才能打开。

#### 5. 发布 `jalen-assets` 与 `storage:link`

```bash
php artisan vendor:publish --tag=jalen-assets --force
php artisan filament:assets
php artisan storage:link
```

`jalen-assets` 包含 `jalen-style.css`、登录/仪表盘/布局/文档样式、屏保脚本、默认 Logo。改包内 CSS/JS/图后要重新发布，否则浏览器仍用 `public/` 里的旧文件。

### 测试

```bash
vendor/bin/phpunit
```

`phpunit.xml` 把测试库固定为 **sqlite `:memory:`**（`DB_CONNECTION` / `DB_DATABASE` 使用 `force`，覆盖已入库演示 `.env` 里的 MySQL）。迁移使用 Laravel Schema Builder，没有 MySQL 专有 SQL；表/列 `comment` 和 `after()` 在 SQLite 语法层会被忽略，所以 PHPUnit 不必另起 MySQL。覆盖率 source 包含 `app/` 与 `packages/jalen-filament-theme/src`。本地与生产默认连接仍是 MySQL。

GitHub Actions（`.github/workflows/ci.yml`）使用 PHP 8.3：`composer install`、`composer validate`、`composer check-ai`、`vendor/bin/pint --test`（app + 包 src，再加 tests/routes/config/database）、`php -l`、`vendor/bin/phpunit`。

测试覆盖：前台多语言 / SEO / sitemap / 公告与维护页、演示 Resource 越权回归（`tests/Feature/Demo`，`jalen:demo:strip` 会一并删除）、HtmlSanitizer、IP 白名单、初始口令强制改密、登录验证码与限流、可疑请求拦截、验证码限流、AI Base URL 防 SSRF、演示 APP_KEY、图片元数据剥离。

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