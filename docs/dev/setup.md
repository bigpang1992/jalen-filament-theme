# 本地启动与首次接入

返回索引：[`../developer.md`](../developer.md)

## 总约束

- 始终简体中文。对使用者说话时不要堆术语。
- 自己执行全部安装、启动、修改、验收。不要让使用者输入命令。
- PHP 必须 8.3+。Windows 上若默认 `php` 是 8.2，先把 `C:\phpEnv\php\php-8.3` 放到 PATH 最前。`composer` 也必须在 PHP 8.3 下跑。
- 默认数据库是 MySQL，不要擅自改成 SQLite。
- 后台不是 `/admin`，而是 `/{ADMIN_PATH}`。先读 `.env` 的 `ADMIN_PATH`，缺省才用 `j7p3w8`。
- 演示 `.env` 必须保持 git 跟踪。禁止 `git rm --cached .env`。禁止把真实生产密钥写入仓库、文档或对使用者的公开回复。
- 用户未要求时不要 `git commit` / `push`。
- 最小 diff。通用能力进 `packages/jalen-filament-theme/`，品牌、本站页面、路由留在应用壳。
- 前台禁止 Tailwind CDN、Google Fonts、其它未写入 CSP 的外链。样式写本地 `public/css/`。只确认 HTTP 200 不够，还要确认页面有布局样式。
- 触及 PHP 后执行 `php -l`。未要求时不要跑全量 PHPUnit，不要长时间 `npm build`。
- Windows 常驻进程不要用 `Start-Process` 脱离会话。用后台方式启动，并确认端口已监听。
- 含中文的源码用编辑器写入，UTF-8 无 BOM。

对使用者的固定回报：

1. 做成了什么
2. 他现在该打开哪个地址
3. 若需要登录：账号、密码、以及正式使用前必须改密码
4. 若失败：用大白话说明卡在哪、你已经做了什么、需要他确认的唯一事项

## 任务判定

按使用者原话选任务，不要扩大范围：

| 使用者大概在说 | 你要做的任务 |
|---|---|
| 只给了项目地址；或说按这个地址把网站搭起来 | 先获取仓库，再本地启动 |
| 跑起来、打开网站、安装、本地看看 | 本地启动 |
| 部署、上线、放到服务器、绑定域名 | 生产部署 |
| 改成我的品牌、店名、介绍 | 改品牌 |
| 加一页、加导航 | 加前台页 |
| 后台能管理某类内容 | 加后台内容管理 |
| 做成官网、公司介绍站 | 切换官网 |
| 做成落地页、报名页、试用页 | 切换落地页 |
| 做成电商、商城、网店 | 切换电商 |
| 做成论坛商城、社区电商 | 切换论坛商城 `forum_shop` |
| 打不开、没样式、密码不对、找不到后台 | 排障 |
| 把主题接到已有 Laravel 项目 | 作为库接入 |

缺关键信息时先问一句再做。生产口令、服务器登录方式、域名，不要猜。

使用者只给了项目地址、没有其它说明时，默认任务就是「获取仓库 + 本地启动」，不要改去做部署或改品牌。

## 只拿到项目地址

仓库地址默认是 `https://github.com/bigpang1992/jalen-filament-theme`。使用者给了别的地址时，以他给的为准。

1. 若当前工作区已经是本仓库根目录，跳到「本地启动」。
2. 否则把仓库获取到本机一个明确目录，并切换到仓库根。可用 git 克隆；没有 git 时下载压缩包并解压。
3. 确认根目录同时存在 `README.md`、`AGENTS.md`、`docs/developer.md`、`composer.json`。缺文件就重新获取，不要在残缺目录里继续。
4. 接着执行「本地启动」。
5. 对使用者回报时，不要讲克隆过程，只给打开地址和登录信息。

## 本地启动

目标：本机可打开前台和后台。默认地址按端口 8002。

1. 确认当前目录是仓库根。若还不是，先做「只拿到项目地址」。
2. 确认 PHP 8.3+、Composer 可用、MySQL 已启动。缺运行环境时先处理；需要使用者安装或点确认时，只说这一件事。
3. 若没有 `.env`，从 `.env.example` 复制，并生成 `APP_KEY`。已有演示 `.env` 则沿用，并核对其 `DB_*` 能连上本机 MySQL。库不存在就创建，账号与 `.env` 保持一致。
4. 执行：

```bash
composer install
composer run setup
composer run seed    # 仅空库首次初始化；已有运营数据不要跑
php artisan storage:link
```

`composer run setup` 已包含 `storage:link`，且不再自动播种；空库首次初始化再执行 `composer run seed`（已有运营数据的库不要执行，避免覆盖配置与内容）。缺链接时后台上传的图片前台会裂图。

5. 若 8002 已被占用，先确认是不是本项目已经在跑；是则直接验收，不是则换端口并同步改 `APP_URL`。
6. 启动：

```bash
php artisan serve --host=127.0.0.1 --port=8002
```

本地/演示默认 `QUEUE_CONNECTION=sync`，留言和订单邮件会在当前请求里处理。若改成 `database` 或 `redis`，必须另开 `php artisan queue:work`，否则邮件会积压。要真正发到邮箱，还需把 `MAIL_MAILER` 配成 SMTP，并把 `MAIL_FROM_ADDRESS` 改成真实发件人。

7. 读取 `.env` 的 `ADMIN_PATH`，做验收。下列地址都应为 200：

- `/`
- `/css/front.css`
- `/{ADMIN_PATH}/login`
- `/css/filament/filament/app.css`
- `/css/filament/jalen-style.css`
- `/css/filament/admin-login-jalen.css`
- `/js/filament/admin-login-screensaver.js`

8. 前台 HTML 不得出现 `cdn.tailwindcss.com`、`fonts.googleapis.com`。首页和登录页要有正常布局，不能是无样式文字堆叠。
9. 样式 404 时执行 `.cursor/skills/publish-jalen-assets/SKILL.md` 的发布步骤后再验。

对使用者回报示例口径：

- 网站首页：`http://127.0.0.1:8002/`
- 管理后台：`http://127.0.0.1:8002/{ADMIN_PATH}/login`
- 演示用户名：`admin`
- 演示密码：`Jl@9kW!4nPx7mQr`
- 提醒：这是试用账号，正式使用前要改掉。第一次输错密码后可能出现图形验证码，这是正常保护。
