# 生产部署与排障

返回索引：[`../developer.md`](../developer.md)

## 生产部署

先读 `.cursor/rules/deploy-server.mdc` 与 `docs/deployment.md`，按该手册在服务器上执行。本文只列模型必须遵守的硬条件。

开工前必须拿到：系统或面板类型、域名、站点目录、服务器操作方式、数据库信息。缺一项就问使用者。

部署红线（细则见 `deploy-server.mdc`）：

- 只动当前项目的代码、目录、数据库和服务，不要碰同机其它项目。
- 不要覆盖或清空运营已改好的配置，以及后台添加的文章、页面、上传文件等数据。禁止用演示 `.env` 覆盖生产 `.env`，禁止生产环境 `migrate:fresh` / `db:seed` / 导入演示数据。
- 有不清楚、不确定的地方，先问使用者，问清楚再操作。

必须做到：

- Web 根目录指向 `public/`，不要指向仓库根。
- PHP 8.3+，扩展至少包括 `pdo_mysql`、`mbstring`、`openssl`、`tokenizer`、`xml`、`curl`、`zip`、`gd`、`fileinfo`。
- 生产环境设置 `APP_ENV=production`、`APP_DEBUG=false`、真实 `APP_URL`。
- 更换 `APP_KEY`、数据库口令、管理员口令、`ADMIN_PATH`。不要继续使用演示值。
- 新口令只写进服务器 `.env`，不要提交到 git，不要写进 README。
- 执行生产依赖安装、迁移、静态资源发布、`storage:link`。
- 只把 `storage`、`bootstrap/cache`、`public/uploads` 交给 Web 用户写权限。
- 上线前运行 `php artisan jalen:doctor`。production 下演示 `APP_KEY`、初始管理员口令、默认 `ADMIN_PATH`（`admin` / `j7p3w8`）、`MAIL_MAILER=log`、`MAIL_FROM_ADDRESS` 仍是 `example.com`、`APP_URL` 仍是本机地址、仍在用的演示会员口令、`QUEUE_CONNECTION=sync` 都会 FAIL。生产队列须用 `database`/`redis` 并常驻 worker；积压过久也会 FAIL。站点在反代之后必须配置与实际链路一致的 `TRUSTED_PROXIES`。`jalen:doctor` 在命令行读不到反代请求头；production 且 `APP_URL` 为 HTTPS、未配置 `TRUSTED_PROXIES` 时至少 WARN。运维页的 Web 请求仍按真实 `X-Forwarded-*` 判断。有 FAIL 就处理完再交付。
- 税率按「折后商品金额 + 运费」计百分比。成品站不能 POST `/templates/{slug}/apply`。
- 日常更新走仓库根 `update.sh`，先改脚本顶部的目录、PHP、站点地址。

验收：

- 域名首页与 `/css/front.css` 为 200，页面有布局，HTML 无未授权 CDN。
- `/{ADMIN_PATH}/login` 与后台 CSS/JS 为 200。
- `jalen:doctor` 通过。

对使用者只回报：网站地址、后台地址、请立刻修改密码、还有没有未完成项。

## 排障

先复现，再改。对使用者只说现象和处理结果。

| 现象 | 你要做的事 |
|---|---|
| 网站打不开 | 确认服务是否在跑、端口是否正确、启动日志有没有报错 |
| 页面没样式 | 先查 CSP 是否拦了外链，再确认本地 CSS 返回 200，再查类名是否对上 |
| 后台没样式 | 重新发布 Filament 与主题静态资源 |
| 找不到后台 | 读 `ADMIN_PATH`，把正确登录地址告诉使用者。不要引导去 `/admin` |
| 密码不对 | 演示口令只在首次创建管理员时生效。库里已有账号时执行 `php artisan jalen:admin:reset-password admin`，把新密码用私下方式告诉使用者 |
| 丢失两步验证 | `php artisan jalen:admin:reset-password admin --disable-mfa` |
| 验证码不显示 | 检查 PHP `gd` 是否启用 |
| 迁移失败 | 检查 MySQL 是否启动、库和账号是否与 `.env` 一致 |
| 正式环境拒绝启动 | 检查是否仍在使用演示 `APP_KEY` 或演示配置，按生产要求更换 |
| 使用者不要演示模块 | `.env` 设 `JALEN_DEMO_MODULES=false` 只隐藏；要删代码时先预览再执行 `php artisan jalen:demo:strip --force` |
| 做成官网或落地页 | 见下文「切换站点类型」；不要把演示商店和官网模块同时全开 |
