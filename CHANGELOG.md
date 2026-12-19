# 更新记录

格式参考 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)。包 `jalen/filament-theme` 与 Starter 同仓发布，共用本文件。

## [未发布]

### 新增

- 站点类型 `JALEN_SITE_KIND`（starter / official / landing）与模块注册表：关闭的模块不注册前台路由、后台菜单与权限点。
- 前台皮肤可从模板中心应用到真实站点；`php artisan jalen:site-kind`、`jalen:site-skin`。
- 官网内容模块：栏目、页面、文章、产品与产品分类、案例、留言、友情链接与联系信息。
- 官网前台补齐产品列表与详情、新闻分类筛选与上下篇、站内搜索；应用官网模板会写入产品栏目与产品内容。
- 官网默认演示改为制造型化工企业结构：关于、产品中心、可持续发展、新闻中心与联系方式均可在后台维护；`official-corp` 为默认推荐模板。对外展示名用短品牌「东华金龙」，地址、电话与邮箱均为虚构演示信息。
- 官网默认皮肤改为制造企业官网版式：白顶栏居中标志、圆角主视觉、金色数据条、分类产品卡、可持续横幅与带日期新闻；切到 official 且未另选模板时自动套用。
- 落地页模块：可管理区块与皮肤、按 slug 访问、表单线索入库，并可设为首页。
- 前台语言增加繁体中文与日语；官网、落地页、皮肤、表单与导航文案覆盖 zh_CN / zh_TW / en / es / fr / de / ja，内容可按语言存储并回退。
- 模板中心按站点类型分流：演示底座保留行业风格模板，官网与落地页各自使用对应形态的预览与内容；应用官网或落地页模板会改写真实演示内容与皮肤。
- 官网默认皮肤补上本地占位图；关于页展示证书与发展历程；新增「加入我们」栏目、岗位与投递留言。
- 站点类型增加 `shop`：PC 商城前台（分类、商品规格、购物车、会员、地址、收藏、优惠券、积分、货到付款与演示支付、订单、物流、售后、评价、秒杀、拼团）与商店后台；演示店名金桥优选，支付不接真实渠道。

### 修复

- Livewire `payload.max_nesting_depth` 调到 32，避免 Filament RichEditor 列表/加粗同步超过默认 10 层后后台提示「页面加载出错」。
- 上传图按 JPEG EXIF Orientation 转正，不依赖 php-exif；关闭 FilePond 客户端转向，避免预览与落盘不一致。
- 后台富文本插图按栏宽和最大高度缩放，并支持拖拽调整宽度。
- 前台产品/新闻列表分页改为本地样式，并按当前语言显示页码与条数。
- 官网新闻分类按当前语言显示；默认演示不再展示示例友情链接；联系说明随语言切换。
- 电商站点后台首页不再因演示总览引用已关闭模块而报错；登录后进入商店仪表盘。商城前台展示后台已上架商品，金额按人民币显示。
- 商城结账：游客不能占用已注册会员邮箱；下单按行锁扣库存，有规格只扣规格；确认收货发积分只记一次；取消订单和售后通过会回滚库存、积分和优惠券。

### 安全

- 演示 Resource 全部接入 `HasResourcePermissions`；没写 `->authorize()` 的自定义 `Action` / `BulkAction` 默认要求 `update` 权限，堵住「只读角色能点表格自定义动作」的越权。
- `APP_ENV=production` 且 `APP_KEY` 为空或仍是仓库演示值时拒绝启动；新增 `php artisan jalen:doctor` 上线自检。
- 登录「失败后出验证码」改为按 IP + 用户名记在缓存（原先只在 session，丢 Cookie 即可绕过）；验证码图片路由按 IP 限流。
- 后台 TOTP 两步验证（Filament 原生 `AppAuthentication` + 恢复码），`ADMIN_MFA_REQUIRED` 可强制。
- VisualEdit 保存：声明的 HTML 字段与含标签的值统一过 `HtmlSanitizer`；500 不再把异常信息回传前端。
- AI Base URL 防 SSRF：production 默认强制 HTTPS、禁止内网 / 保留地址 / localhost。
- `BlockSuspiciousRequests` 改为按路径段 / 后缀匹配，默认不再误伤 curl、python-requests 等正常客户端（可用 `SECURITY_BLOCK_SCRIPT_UA` 打开）。
- 后台增删改写审计日志（只记字段名）。
- ≤200KB 的小图原样落盘前无损剥离 EXIF / GPS / 文本块；带旋转方向的 JPEG 改走重编码。

### 新增

- `php artisan jalen:admin:reset-password`、`php artisan jalen:demo:strip`。
- 运维状态页（队列积压、失败任务、计划任务），权限 `ops.view`。
- 站点设置：前台公告条、前台维护模式（管理员登录后仍可浏览）。
- AI 设置页显示近 7 天调用量与最近记录（`foundation_ai_usage_logs`）。
- 前台 canonical / hreflang / Open Graph，`/sitemap.xml`。
- 权限点名称与分组走语言包，跟随后台语言切换；业务模块权限移到宿主 `permission_modules` / `AdminPermissions::registerModule()`。
- 演示模块总开关 `JALEN_DEMO_MODULES`。
- `JalenMiddleware::register()` 一行注册全部中间件。
- 包内 `LICENSE`、本文件。

### 变更

- README 改为面向不会编程的使用者：全文白话，不含命令与代码；只提供项目地址时，AI 也能按其中说明把网站搭起来。
- `docs/developer.md` 改为直接写给模型执行的操作说明，覆盖启动、部署、改站与排障。
- `update.sh`：`reset --hard` 前后暂存/还原 `.env`（仓库跟踪的演示 `.env` 不再覆盖生产配置）；只把 `storage`、`bootstrap/cache`、`public/uploads` 交给 Web 用户；迁移期间 `artisan down`，失败自动 `up`；冒烟加 `jalen:doctor`。
- `composer run setup` 增加 `db:seed`（演示数据幂等），发布 `jalen-foundation-config` 不再 `--force` 覆盖本项目配置。
- 生产默认关闭启动时静态资源自动同步（`JALEN_AUTO_SYNC_ASSETS`）。
- ApexCharts 只在声明的页面（默认组件库）同步加载。
- 欢迎页并入仪表盘，`/welcome` 302 到首页。
- `alareqi/filament-tree` 改从 Packagist 安装，去掉 VCS 仓库源。
- CI 增加 `composer validate`、`composer check-ai`、全量 Pint；`pint.json` 放宽 `types_spaces` 以兼容 Filament demo 风格。
- 会员 Resource 默认不再硬编码 `App\Models\User`，宿主没有用户模型时不注册。

### 修复

- 前台 locale 302 导致的 CI 红（`ExampleTest` / `FrontPagesTest`）；编译后的 Blade 视图不再入库。
- `filament-docs.css` 补暗色模式；后台与前台模板页支持 `prefers-reduced-motion`；`front-templates.css` 补 RTL。
