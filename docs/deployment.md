# Jalen Filament Starter 服务器部署手册

> 适用：Laravel 12 + Filament 5 + PHP 8.3 + 包 `jalen/filament-theme`  
> 日常更新脚本：[update.sh](../update.sh)（生产入口建议薄包装 `exec` 到仓库内该文件）  
> 宝塔面板：见文末 **附录 C**  
> **给 AI 的红线**：只动当前项目；不得覆盖运营配置和后台文章等数据；不清楚先问。详见 `.cursor/rules/deploy-server.mdc`。

---

## 1. 部署概览

本仓库根目录即 **单个 Laravel 应用**；主题 / Foundation 在 `packages/jalen-filament-theme/`。

| 组件 | 说明 |
|------|------|
| 应用目录 | 仓库根目录 |
| 入口 | `public/index.php`（**Web 根目录必须指向 `public/`**） |
| 运行时 | PHP 8.3 + PHP-FPM + Nginx（一般不需要 Node） |
| 数据库 | MySQL 8（默认）；演示 `.env` 已入库，**上线必改** |
| 后台入口 | `/{ADMIN_PATH}`，默认 `j7p3w8`（**不是** `/admin`） |
| 上传 | `storage/app/public` + `php artisan storage:link` |

### 不需要的东西（常见误解）

| 不需要 | 原因 |
|--------|------|
| Node / npm / Vite 构建主题 | Jalen / Filament 资源走 `filament:assets` + `jalen-assets` |
| 裸路径 `/admin` | 使用 `ADMIN_PATH` |
| 把站点根指到仓库根 | 必须指到 `public/` |

---

## 2. 服务器要求

### 2.1 PHP 8.3+

| 扩展 | 用途 |
|------|------|
| `pdo_mysql` | 数据库 |
| `mbstring` / `openssl` / `tokenizer` / `xml` / `ctype` / `json` / `curl` / `zip` | Laravel 核心 |
| `gd` | 登录图形验证码（mews/captcha）、图片处理 |
| `fileinfo` | 上传 MIME |
| `intl` | 本地化（推荐） |
| `bcmath` | 推荐 |
| `exif` | 照片方向（可选；上传管线已自解析 JPEG Orientation） |

```bash
php -v   # 必须 8.3.x
php -m | grep -Ei 'pdo_mysql|mbstring|fileinfo|gd|intl|zip|bcmath|exif'
```

### 2.2 MySQL 8.0+

- 字符集 `utf8mb4` / `utf8mb4_unicode_ci`
- 账号需 `CREATE` / `ALTER` / `INDEX`（迁移）

### 2.3 Nginx + PHP-FPM

- 运行目录 → `.../public`
- 建议 `upload_max_filesize` / `post_max_size` ≥ 业务上传上限

---

## 3. 首次部署

### 3.1 拉取代码

```bash
cd /www/wwwroot
git clone <仓库地址> jalen-filament
cd jalen-filament
```

### 3.2 安装依赖

```bash
PHP=/www/server/php/83/bin/php   # 按实际调整
$PHP /usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction
```

### 3.3 配置 `.env`

演示仓可能已有 `.env`，**生产不要直接沿用演示口令与 APP_KEY**。

```bash
cp .env.example .env   # 若无可覆盖的生产 env
$PHP artisan key:generate
```

至少确认：

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://你的域名
APP_KEY=base64:...          # key:generate
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=jalen_filament
DB_USERNAME=...
DB_PASSWORD=...
ADMIN_PATH=改成不易猜的路径
JALEN_FOUNDATION_ADMIN_USERNAME=admin
JALEN_FOUNDATION_ADMIN_PASSWORD=强口令
CAPTCHA_DISABLE=false
SECURITY_HSTS_ENABLED=true
# 生产必须 QUEUE_CONNECTION=database 或 redis，并常驻 queue worker。演示 .env 可保持 sync。
# php artisan queue:work --sleep=1 --tries=3
QUEUE_CONNECTION=database
MAIL_MAILER=smtp
MAIL_FROM_ADDRESS=noreply@你的域名
# 站点在 Nginx / 负载均衡之后时，填真实反代 IP（逗号分隔）。不要在生产使用 *。
# TRUSTED_PROXIES=127.0.0.1
```

### 3.4 迁移与资源

```bash
$PHP artisan migrate --force
$PHP artisan filament:assets
$PHP artisan vendor:publish --tag=jalen-assets --force
# 仓库已自带 config/jalen-foundation.php 等；勿加 --force，否则会用包内默认覆盖本项目配置
$PHP artisan vendor:publish --tag=jalen-foundation-config
$PHP artisan storage:link
$PHP artisan jalen:doctor   # production 下演示 APP_KEY、初始口令、默认 ADMIN_PATH、MAIL_MAILER=log、MAIL_FROM example.com、APP_URL 本机地址、演示会员口令、QUEUE_CONNECTION=sync 会 FAIL；database/redis 队列须有 worker；production 且 APP_URL 为 HTTPS、未配 TRUSTED_PROXIES 至少 WARN（命令行看不到反代头；运维页按真实请求头判断）
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan filament:optimize
# 或仓库根：composer run optimize-prod
# 本地性能说明见 docs/performance.md（勿在开发机长期开 config:cache）
```

### 3.5 权限

```bash
# 代码目录保持 root 属主，Web 用户只拿运行时目录的写权限
chown -R www:www storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
chown root:www .env
chmod 640 .env
chmod 755 update.sh
```

### 3.6 Nginx

见 §5。站点「运行目录」必须是 `public/`。

---

## 4. 环境变量要点

| 变量 | 生产建议 |
|------|----------|
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://域名` |
| `ADMIN_PATH` | 非默认、非字典词 |
| `CAPTCHA_DISABLE` | `false` |
| `SECURITY_HEADERS_ENABLED` | `true` |
| `SECURITY_HSTS_ENABLED` | 全站 HTTPS 后可 `true` |
| `TRUSTED_PROXIES` | 真实反代 IP；本地留空。生产不要用 `*` |
| `QUEUE_CONNECTION` | 生产用 `database` 或 `redis`，并常驻 `queue:work`；`sync` 仅演示 |
| `ADMIN_ALLOWED_IPS` | 能固定出口时填 CIDR；留空不限制 |
| `SECURITY_LIMIT_*` | 见 `.env.example` |

改 `.env` 后必须：

```bash
php artisan optimize:clear && php artisan config:cache
```

---

## 5. Nginx / PHP-FPM

### 5.1 Nginx 示例

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.com;

    ssl_certificate     /etc/letsencrypt/live/your-domain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.com/privkey.pem;

    # 关键：Web 根必须指向 public/
    root /www/wwwroot/jalen-filament/public;
    index index.php;

    charset utf-8;
    client_max_body_size 12M;

    gzip on;
    gzip_comp_level 5;
    gzip_min_length 1024;
    gzip_vary on;
    gzip_types text/plain text/css application/javascript application/json application/xml image/svg+xml;

    access_log /var/log/nginx/jalen-filament.access.log;
    error_log  /var/log/nginx/jalen-filament.error.log;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/tmp/php-cgi-83.sock;   # 宝塔常见；或 php8.3-fpm.sock
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
    }

    location ~* ^/(css|js|fonts|images)/ {
        expires 7d;
        add_header Cache-Control "public";
        access_log off;
    }

    location ~ /\.(env|git|htaccess|DS_Store) {
        deny all;
        return 404;
    }

    location = /up {
        try_files $uri /index.php?$query_string;
        access_log off;
    }
}

server {
    listen 80;
    server_name your-domain.com;
    return 301 https://$host$request_uri;
}
```

### 5.2 PHP 建议

```ini
expose_php = Off
memory_limit = 256M
upload_max_filesize = 8M
post_max_size = 10M
max_execution_time = 60
date.timezone = Asia/Shanghai
```

宝塔禁用函数：不要禁用 `putenv`、`proc_open`（Composer / 部分工具会挂）。

---

## 6. 日常更新（推荐）

仓库根 [`update.sh`](../update.sh) 为**唯一真源**。首次上线前改脚本顶部：

- `APP_DIR` / `PHP` / `COMPOSER` / `WEB_USER` / `WEB_GROUP` / `SITE_URL` / `BRANCH`

服务器薄包装示例（`/update.sh`）：

```bash
#!/usr/bin/env bash
exec /www/wwwroot/jalen-filament/update.sh "$@"
```

执行：

```bash
bash /update.sh
# 或
bash /www/wwwroot/jalen-filament/update.sh
```

脚本会：暂存 `.env` → `fetch` + `reset --hard` → 还原 `.env` → `composer install --no-dev` → 权限（仅 `storage`、`bootstrap/cache`、`public/uploads` 归 Web 用户，`.env` 为 `root:www 640`）→ `artisan down` + `migrate --force` → `filament:assets` + `jalen-assets` → `optimize` / `filament:optimize` → `artisan up` → 重载 PHP-FPM/Nginx → `jalen:doctor` + HTTP 冒烟。任一步失败时 trap 会还原 `.env` 并执行 `artisan up`。

> 仓库刻意跟踪演示 `.env`，`git reset --hard` 本会用演示值覆盖生产配置；`git clean -e .env` 只对**未跟踪**文件生效，挡不住这一点，所以脚本在 reset 前后显式暂存/还原。请勿在生产目录裸跑 `git reset --hard`。

日志默认：`/var/log/jalen-filament-update.log`。

**更新前建议备份数据库**：

```bash
mysqldump -u用户 -p --single-transaction 库名 | gzip > /backup/db-$(date +%F-%H%M).sql.gz
```

---

## 7. 上线检查清单

| 项 | 要求 |
|----|------|
| `APP_DEBUG` | `false` |
| `APP_KEY` | 非演示值（production 下仍是演示值时网站直接拒绝启动） |
| `php artisan jalen:doctor` | 无 FAIL |
| 队列 | 非 `sync` 时 Supervisor/systemd 常驻 `queue:work` |
| 定时任务 | `forum_shop` 需每分钟执行 `php artisan schedule:run`（订单超时取消、交付重试、会员到期提醒） |
| 发信 | `MAIL_MAILER` 非 log，`MAIL_FROM_ADDRESS` 非 example.com |
| 两步验证 | 建议 `ADMIN_MFA_REQUIRED=true`，管理员在「个人资料」绑定 TOTP |
| 演示模块 | 交付业务项目时 `JALEN_DEMO_MODULES=false` 或 `php artisan jalen:demo:strip --force` |
| `ADMIN_PATH` | 已改 |
| 管理员口令 | 已改（勿写回仓库） |
| 站点根 | `public/` |
| 资源 | `jalen-style.css` / `admin-login-jalen.css` 等 200 |
| HTTPS / HSTS | 按需开启 |
| 验证码 | `gd` 已装，`CAPTCHA_DISABLE=false` |

冒烟：

```bash
curl -sL -o /dev/null -w "%{http_code}\n" https://域名/        # 200 默认语言首页
curl -sL -o /dev/null -w "%{http_code}\n" https://域名/about
curl -s -o /dev/null -w "%{http_code}\n" https://域名/sitemap.xml
curl -s -o /dev/null -w "%{http_code}\n" https://域名/up
curl -s -o /dev/null -w "%{http_code}\n" https://域名/$ADMIN_PATH/login
curl -s -o /dev/null -w "%{http_code}\n" https://域名/css/filament/jalen-style.css
```

---

## 8. 故障排查

| 现象 | 处理 |
|------|------|
| 页面 500、日志空 | `chown -R www:www storage bootstrap/cache` |
| 首页正常、内页 404 | 运行目录改为 `public/` + Laravel 伪静态 |
| 改了 `.env` 不生效 | `optimize:clear && config:cache` |
| 后台样式错乱 | `filament:assets` + `vendor:publish --tag=jalen-assets --force` |
| 验证码不显示 | 装 `gd`；检查 captcha 配置 |
| 找不到后台 | 不是 `/admin`，是 `/{ADMIN_PATH}` |
| 忘记管理员口令 / 丢了 TOTP 手机 | `php artisan jalen:admin:reset-password admin [--disable-mfa]` |
| 生产启动报「演示 APP_KEY」 | `php artisan key:generate --force` 后 `config:cache` |
| Composer 报 PHP 过低 | 全程用 PHP 8.3 二进制，勿用系统 8.2 |
| `artisan serve` 报 `config` 不存在 | `bootstrap/app.php` 里 `trustProxies` 须用 `env('TRUSTED_PROXIES')`，不可用 `config()` |

---

## 9. 回滚

```bash
cd /www/wwwroot/jalen-filament
git log --oneline -5
git reset --hard <上一稳定 commit>
# 再跑 update.sh 后半段，或完整 bash update.sh（会再次拉 origin）
```

数据库无自动回滚；依赖备份恢复。

---

## 附录 A：文件清单速查

| 路径 | 部署需处理 |
|------|------------|
| `app/`、`packages/`、`config/`、`routes/`、`resources/` | clone 即有 |
| `public/index.php`、`public/css/front.css` | clone 即有 |
| `public/css/filament/*`、`public/js/filament/*` | **`filament:assets` + `jalen-assets`** |
| `storage/`、`bootstrap/cache/` | 可写权限 |
| `.env` | 生产自备；仓库里的是演示值，`update.sh` 在 `reset --hard` 前后暂存/还原本机 `.env` |
| `vendor/` | `composer install --no-dev` |
| `update.sh` | 保持可执行 `755` |

---

## 附录 B：宝塔面板专章

| 项 | 宝塔取值 |
|----|----------|
| PHP CLI | `/www/server/php/83/bin/php` |
| PHP-FPM | `php-fpm-83`；`/etc/init.d/php-fpm-83 reload` |
| 建议站点根 | `/www/wwwroot/jalen-filament`；**运行目录 → `public/`** |
| Composer | `$PHP /usr/local/bin/composer …` |

首次骨架与 §3 相同；常规更新优先跑仓库内 `update.sh`（改好顶部路径后）。

伪静态选 Laravel；SSL 强制 HTTPS；禁用函数勿拦 `putenv` / `proc_open`。
