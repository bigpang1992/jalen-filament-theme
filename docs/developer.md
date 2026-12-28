# 给模型的操作说明

读者是正在本仓库工作的 AI，不是最终使用者。  
最终使用者看根目录 `README.md`，其中没有命令。使用者把白话需求发给你之后，你按本文执行，再用大白话告诉他结果。不要把命令、路径、报错原文丢给不会编程的使用者，除非他明确要看。

先读根目录 `AGENTS.md` 与 `.cursor/rules/`。细则冲突时，以门禁、改动地图、运行时规则、部署红线为准。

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
- 上线前运行 `php artisan jalen:doctor`。production 下演示 `APP_KEY`、初始管理员口令、默认 `ADMIN_PATH`（`admin` / `j7p3w8`）、`MAIL_MAILER=log`、`MAIL_FROM_ADDRESS` 仍是 `example.com`、`APP_URL` 仍是本机地址、仍在用的演示会员口令都会 FAIL。队列若不是 `sync`，必须常驻 worker；积压过久也会 FAIL。有 FAIL 就处理完再交付。
- 税率按「折后商品金额 + 运费」计百分比。成品站不能 POST `/templates/{slug}/apply`。
- 日常更新走仓库根 `update.sh`，先改脚本顶部的目录、PHP、站点地址。

验收：

- 域名首页与 `/css/front.css` 为 200，页面有布局，HTML 无未授权 CDN。
- `/{ADMIN_PATH}/login` 与后台 CSS/JS 为 200。
- `jalen:doctor` 通过。

对使用者只回报：网站地址、后台地址、请立刻修改密码、还有没有未完成项。

## 改品牌

1. 若站点还没在本地跑起来，先做「本地启动」。
2. 用使用者给的品牌名和业务重写前台首页、关于页文案。不要照搬演示占位句。
3. 视图只改 `resources/views/front/`。样式继续用本地 `public/css/front.css`，类名保持 `jf-`。
4. 站点名和 Logo 优先走站点设置，不要把旧演示名写死。告诉使用者登录后台后在哪里改名称和标志。
5. 除非使用者明确要求，不要改 `ADMIN_PATH`，不要改主题包登录皮肤。
6. 验收：`/`、`/about`、`/css/front.css` 为 200；无未授权 CDN；首页能看出新品牌；触及 PHP 则 `php -l`。

可先让使用者在已启动的站点打开模板页挑选风格。有匹配模板时，读取 `resources/ai-prompts/` 里对应提示词并执行。

## 切换站点类型

一次运行一种主站点类型。默认 `starter` 保持演示商店 / 人事 / 项目 / 博客。不要把官网模块和全部演示模块同时打开。

```bash
php artisan jalen:site-kind
php artisan jalen:site-kind official
php artisan jalen:site-kind landing
php artisan jalen:site-kind shop
php artisan jalen:site-kind starter
php artisan jalen:site-skin tech-aurora
php artisan jalen:site-skin official-corp
php artisan jalen:site-skin landing-trial
php artisan jalen:site-skin shop-mall
```

也可改 `.env` 的 `JALEN_SITE_KIND`，或登录后台打开「站点类型」。后台「站点类型」与 artisan 会写入运行时表，优先生效。

- `official`：打开内容模块（栏目、页面、文章、产品、产品分类、案例、留言、友情链接），关闭商店 / 人事 / 项目 / 博客演示。默认官网演示对标制造型化工企业：首页、关于我们、产品中心、可持续发展、新闻中心、加入我们、联系我们。关于页含证书区块与发展历程，演示配图在 `public/images/official/`，用写实照片，不要再用 SVG 占位。对外品牌用短名「东华金龙 / Donghua Jinlong」，地址、电话、邮箱均为虚构演示信息（演示园区科创路18号、400-000-1979、donghua@example.com），不要写成对方工商全称或真实联系方式。默认皮肤是 `official-corp`（白顶栏、居中标志、圆角主视觉、金色数据与分类产品卡）。前台默认语言用无前缀地址：`/`、`/products`、`/news`、`/pages/sustainability`、`/pages/careers`、`/contact`、`/search`。其它公开语言仍带前缀，例如 `/en/products`。案例仍可在后台维护，默认导航不突出。产品不要复用演示商店商品；后台菜单是「产品」「产品分类」。已有库切到 official 时 seeder 会覆盖为这套演示内容；未另选皮肤时写入 `official-corp`。样式在 `public/css/front-corp.css`。
- `landing`：打开内容 + 落地页。前台首页为已设首页的落地页；其它页默认语言 `/lp/{slug}`，其它语言 `/en/lp/{slug}`。线索在后台「落地页 → 线索」。默认演示含主视觉图/短视频、数据条、卖点、图集、流程、评价与问答，素材在 `public/images/landing/` 与 `public/videos/landing/`，后台落地页可改文案和路径。
- `shop`：打开商店模块，关闭官网 CMS 与人事 / 项目 / 博客。前台是完整 PC 商城：分类与子分类、品牌筛选与品牌列表、规格与商品参数及列表参数筛选、搜索、购物车勾选、立即购买、会员注册登录、资料与改密、忘记密码、地址簿增改、收藏、浏览记录、领券中心、商品页去领券、注册赠券、会员价与会员组折扣、积分、余额演示充值与余额支付、货到付款与演示支付、发票、快递或到店自提、订单状态筛选、物流轨迹、取消/确认收货、结算成功页、售后列表、退货寄回运单、撤销待审核售后、评价中心、秒杀场次、拼团、商城资讯、帮助文章、关于/配送/隐私/条款单页、邀请码。演示店名「Jalen优选 / Jalen Select」，电话 400-000-2608、邮箱 shop@example.com，均为虚构。演示会员 `buyer@example.com` / `Shop@1234`，余额 200，优惠券 `JQ10`。游客结账若填写已注册会员邮箱，必须先登录，不能把订单绑到该会员并改其资料。有规格的商品只扣规格库存。取消未发货订单、后台取消、仅退款通过、退货完成后，回滚库存、销量、已用积分和优惠券；已支付的余额或演示支付会退回会员余额。商品走现有 `products` 表和 `product_skus`，不要复用官网 CMS 产品。后台登录后进入商店仪表盘，可管分类、品牌、商品规格与多图、商品参数（含是否用于列表筛选）、库存、订单发货填运单与发票并导出订单、自提备货与核销、客户积分、余额与会员组、优惠券（含注册赠送）、售后（含退货物流与售后原因）、运费模板、自提门店、秒杀、拼团、轮播、商城资讯/帮助/单页和财务概览（含浏览排行）；金额按人民币显示。前台展示 `is_visible` 的商品。切入 shop 时种子会写入演示分类/子分类/品牌/商品/券/运费/秒杀/自提门店/资讯，并把其它商店商品、分类和品牌设为未上架。默认皮肤 `shop-mall`，样式 `public/css/front-mall.css`。前台版式参考 BeikeShop 演示站的 PC 结构：白顶栏、可见搜索、分类导航、圆角主视觉、分类入口、列表侧栏筛选、详情图文分栏、购物车步骤条和登录/注册双栏；品牌与商品仍用虚构演示数据。前台默认语言用无前缀地址：`/`、`/products`、`/brands`、`/cart`、`/checkout`、`/orders`、`/login`、`/help`、`/coupons`、`/news`、`/groups`、`/pages/about`。其它公开语言仍带前缀，例如 `/en/cart`。不接真实支付密钥，演示支付即时记已付。参考公开商城的流程与版式即可，禁止搬对方 Logo、商品图、CSS/JS 或整仓源码。`kind=shop` 时商店不再受演示总闸关闭。移动端、小程序、APP、直播不在本类型范围。LikeShop PC 前台对砍价、签到、抽奖、分销地址会显示页面不存在，这些只在其后台和移动端，本类型不搬。
- 前台语言：`zh_CN`、`zh_TW`、`en`、`es`、`fr`、`de`、`ja`（另保留 `ar`）。后台「系统 → 前台语言」可开关多语言、选默认语言和勾选支持语言，保存后立即生效。关闭多语言时只用默认语言，不显示切换器，全部走无前缀地址；访问未启用语言前缀会 302 到默认语言无前缀页。默认语言前缀 `/{default}/...` 会 301 到无前缀对应页，且带 `Cache-Control: no-store`，避免后台改默认语言后浏览器沿用旧跳转。`GET /` 直接出默认语言首页，不再按 Accept-Language 改写。界面文案在 `lang/{locale}/front.php`；内容译文写在各条记录的 `i18n` JSON，缺语言时回退默认字段，不会因切换语言报错。
- 前台 SEO：布局输出 `canonical`、多语言 `hreflang`（含 `x-default`）、Open Graph / Twitter、JSON-LD；`/sitemap.xml` 按公开语言互指；`/robots.txt` 声明 sitemap 并屏蔽后台与购物车/登录/会员等私有路径。内容页用各语言的 `seo_title` / `seo_description`。私有页默认 `noindex`。
- 模板中心 `/templates` 按当前站点类型列出不同目录：`starter` 仍是原行业风格演示模板；`official` 只列官网形态（默认推荐 `official-corp` 制造企业官网版式：主视觉、关于、数据、分类产品、可持续发展、新闻、联系）；`landing` 只列落地页形态（试用、活动、课程报名、表单 CTA）；`shop` 只列商城形态（默认 `shop-mall`）。详情预览与「应用到网站」也只接受当前类型的 slug。应用 `official-corp` 后真实官网首页与内页都会换上这套皮肤，内容仍走 CMS。
- 官网 / 落地页应用模板时，除换皮肤外还会改写对应演示内容（官网首页、栏目、产品与新闻案例、落地页首页文案与表单标题），后台仍可继续改。`starter` 应用仍主要换演示皮肤。
- 皮肤命令须使用当前类型下的 slug，例如官网 `official-corp`、落地页 `landing-trial`；演示底座仍可用 `tech-aurora`。
- 切回 `starter` 后原演示模块仍可用。`jalen:demo:strip` 仍只删演示代码，不删官网 / 落地页；电商站点依赖商店代码，不要在 `shop` 类型下执行 strip。

切换后执行 `php artisan optimize:clear`。种子在首次切入 official / landing / shop 时自动写入可演示内容。

## 加前台页

1. 在 `resources/views/front/` 新增页面，继承 `front.layouts.app`。
2. 在 `routes/web.php` 挂上前台路由：默认语言无前缀，其它语言 `/{locale}/...`，默认语言前缀 301 到无前缀页。
3. 导航能点进该页。品牌名用站点设置，不要写死。
4. 样式只用本地 CSS。禁止外链。
5. 验收：新页面与 `css/front.css` 为 200；HTML 无未授权 CDN；页面有布局。

## 加后台内容管理

1. 业务 Resource 放在 `app/Filament/Resources/`，不要放进主题包。
2. 挂到 admin Panel，菜单可见。
3. 权限按 Foundation 惯例注册。业务权限点写到宿主 `config/jalen-foundation.php` 的 `permission_modules`，或走 `AdminPermissions::registerModule`。
4. 图片字段使用主题上传组件，并套体积与压缩限制。不要再叠加头像模式。
5. 先打通后台新增、编辑、列表。使用者没要求时，不必同时做前台列表。
6. 验收：触及 PHP 则 `php -l`；能说明后台从哪个菜单进入。若本地已启动且能登录，再实际打开列表确认。

图片字段标准写法：

```php
AdminUpload::applyImageLimits(
    ImageUpload::style(
        FileUpload::make('…')->disk('public')->directory('…')->nullable(),
        ImageUpload::VARIANT_COVER
    ),
    2048
);
```

头像用方形变体。预览依赖主题已注入的缩略图组件，不要把它当成静态资源去发布。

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

## 改代码时

| 要改什么 | 去哪里 |
|---|---|
| 后台路径 | `.env` 的 `ADMIN_PATH`、`config/jalen-foundation.php`、Panel 路径 |
| 登录页外观 | 主题包内登录样式、登录品牌视图、屏保脚本，改完同步到 `public/` |
| 个人资料、自己的头像 | `app/Filament/Pages/Auth/EditProfile.php` |
| 站点名、左上角 Logo | 站点设置 |
| 前台页面 | `resources/views/front/`、`routes/web.php`、`public/css/front.css` |
| 站点类型 / 皮肤 / 官网 / 落地页 | `config/jalen-site.php`、`App\Support\Site*`、`App\Support\FrontTemplates`、`App\Support\Templates\*`、`app/Filament/Resources/Cms`、`Landing` |
| 电商前台与后台 | `app/Http/Controllers/Front/Shop*`、`app/Support/Shop*`、`resources/views/front/shop/`、`app/Filament/Resources/Shop/` |
| 主题、权限、系统页、上传压缩 | `packages/jalen-filament-theme/` |
| 安全头、白名单、限流 | `config/security.php` 与对应中间件 |
| 部署 | `docs/deployment.md`、`update.sh` |

额外禁止：

- 不要对 Filament Panel 调用不存在的语言接口。
- 资料页不要改成 simple 布局。
- Filament 页面或小组件视图顶层不要写样式链接，也不要留下 UTF-8 BOM。
- 改了 `.cursor/` 规则或技能后，执行 `composer sync-ai`。不要手改各编辑器镜像目录。
- 不要把其它业务仓的专属模块拷进来。

## 作为库接入

仅当任务是把主题接到**已有** Laravel 12 + Filament 5 项目时走本节。完整片段见 `packages/jalen-filament-theme/README.md` 与 `packages/jalen-filament-theme/stubs/panel-provider.stub.php`。

1. 安装包，发布主题资源，发布 Filament 资源，建立存储链接。
2. 在 Panel 注册主题插件。只要外观时不要打开 Foundation。
3. 需要仪表盘、权限、系统页时，再发布配置、迁移，并打开 Foundation。
4. 在 `bootstrap/app.php` 注册包提供的中间件。
5. 图片字段继续用上传组件加压缩限制。

本仓库根目录本身已经是完整应用。使用者只是要一个带后台的网站时，不要改走「作为库接入」。

## 相关文件

- 使用者说明：`README.md`
- 智能体总览：`AGENTS.md`
- 生产部署：`docs/deployment.md`、`.cursor/rules/deploy-server.mdc`
- 访问速度：`docs/performance.md`
- 本地启停技能：`.cursor/skills/start-local-jalen-starter/SKILL.md`
- 静态资源技能：`.cursor/skills/publish-jalen-assets/SKILL.md`
- 模板提示词：`resources/ai-prompts/`
