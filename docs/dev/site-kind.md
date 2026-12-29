# 品牌、站点类型与论坛商城

返回索引：[`../developer.md`](../developer.md)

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
php artisan jalen:site-kind forum_shop
php artisan jalen:site-kind starter
php artisan jalen:site-skin tech-aurora
php artisan jalen:site-skin official-corp
php artisan jalen:site-skin landing-trial
php artisan jalen:site-skin shop-mall
php artisan jalen:site-skin forum-community
```

也可改 `.env` 的 `JALEN_SITE_KIND`，或登录后台打开「站点类型」。后台「站点类型」与 artisan 会写入运行时表，优先生效。

- `official`：打开内容模块（栏目、页面、文章、产品、产品分类、案例、留言、友情链接），关闭商店 / 人事 / 项目 / 博客演示。默认官网演示对标制造型化工企业：首页、关于我们、产品中心、可持续发展、新闻中心、加入我们、联系我们。关于页含证书区块与发展历程，演示配图在 `public/images/official/`，用写实照片，不要再用 SVG 占位。对外品牌用短名「东华金龙 / Donghua Jinlong」，地址、电话、邮箱均为虚构演示信息（演示园区科创路18号、400-000-1979、donghua@example.com），不要写成对方工商全称或真实联系方式。默认皮肤是 `official-corp`（白顶栏、居中标志、圆角主视觉、金色数据与分类产品卡）。前台默认语言用无前缀地址：`/`、`/products`、`/news`、`/pages/sustainability`、`/pages/careers`、`/contact`、`/search`。其它公开语言仍带前缀，例如 `/en/products`。案例仍可在后台维护，默认导航不突出。产品不要复用演示商店商品；后台菜单是「产品」「产品分类」。已有库切到 official 时 seeder 会覆盖为这套演示内容；未另选皮肤时写入 `official-corp`。样式在 `public/css/front-corp.css`。
- `landing`：打开内容 + 落地页。前台首页为已设首页的落地页；其它页默认语言 `/lp/{slug}`，其它语言 `/en/lp/{slug}`。线索在后台「落地页 → 线索」。默认演示含主视觉图/短视频、数据条、卖点、图集、流程、评价与问答，素材在 `public/images/landing/` 与 `public/videos/landing/`，后台落地页可改文案和路径。
- `shop`：打开商店模块，关闭官网 CMS 与人事 / 项目 / 博客。前台是完整 PC 商城：分类与子分类、品牌筛选与品牌列表、规格与商品参数及列表参数筛选、搜索、购物车勾选、立即购买、会员注册登录、资料与改密、忘记密码、地址簿增改、收藏、浏览记录、领券中心、商品页去领券、注册赠券、会员价与会员组折扣、积分、余额演示充值与余额支付、货到付款与演示支付、发票、快递或到店自提、订单状态筛选、物流轨迹、取消/确认收货、结算成功页、售后列表、退货寄回运单、撤销待审核售后、评价中心、秒杀场次、拼团、商城资讯、帮助文章、关于/配送/隐私/条款单页、邀请码。演示店名「Jalen优选 / Jalen Select」，电话 400-000-2608、邮箱 shop@example.com，均为虚构。演示会员 `buyer@example.com` / `Shop@1234`，余额 200，优惠券 `JQ10`。游客结账若填写已注册会员邮箱，必须先登录，不能把订单绑到该会员并改其资料。用已有游客订单的邮箱注册时不会直接接管，系统发送邮件链接，邮箱持有人设置密码后才认领这些订单；注册与认领和 `forum_shop` 共用 `ShopRegistration`。有规格的商品只扣规格库存。取消未发货订单、后台取消、仅退款通过、退货完成后，回滚库存、销量、已用积分和优惠券；已支付的余额或演示支付会退回会员余额。商品走现有 `products` 表和 `product_skus`，不要复用官网 CMS 产品。后台登录后进入商店仪表盘，可管分类、品牌、商品规格与多图、商品参数（含是否用于列表筛选）、库存、订单发货填运单与发票并导出订单、自提备货与核销、客户积分、余额与会员组、优惠券（含注册赠送）、售后（含退货物流与售后原因）、运费模板、自提门店、秒杀、拼团、轮播、商城资讯/帮助/单页和财务概览（含浏览排行）；金额按人民币显示。前台展示 `is_visible` 的商品。切入 shop 时种子会写入演示分类/子分类/品牌/商品/券/运费/秒杀/自提门店/资讯，并把其它商店商品、分类和品牌设为未上架。默认皮肤 `shop-mall`，样式 `public/css/front-mall.css`。前台版式参考 BeikeShop 演示站的 PC 结构：白顶栏、可见搜索、分类导航、圆角主视觉、分类入口、列表侧栏筛选、详情图文分栏、购物车步骤条和登录/注册双栏；品牌与商品仍用虚构演示数据。前台默认语言用无前缀地址：`/`、`/products`、`/brands`、`/cart`、`/checkout`、`/orders`、`/login`、`/help`、`/coupons`、`/news`、`/groups`、`/pages/about`。其它公开语言仍带前缀，例如 `/en/cart`。不接真实支付密钥，演示支付即时记已付。参考公开商城的流程与版式即可，禁止搬对方 Logo、商品图、CSS/JS 或整仓源码。`kind=shop` 时商店不再受演示总闸关闭。移动端、小程序、APP、直播不在本类型范围。LikeShop PC 前台对砍价、签到、抽奖、分销地址会显示页面不存在，这些只在其后台和移动端，本类型不搬。
- 前台语言：`zh_CN`、`zh_TW`、`en`、`es`、`fr`、`de`、`ja`（另保留 `ar`）。后台「系统 → 前台语言」可开关多语言、选默认语言和勾选支持语言，保存后立即生效。关闭多语言时只用默认语言，不显示切换器，全部走无前缀地址；访问未启用语言前缀会 302 到默认语言无前缀页。默认语言前缀 `/{default}/...` 会 301 到无前缀对应页，且带 `Cache-Control: no-store`，避免后台改默认语言后浏览器沿用旧跳转。`GET /` 直接出默认语言首页，不再按 Accept-Language 改写。界面文案在 `lang/{locale}/front.php`；内容译文写在各条记录的 `i18n` JSON，缺语言时回退默认字段，不会因切换语言报错。
- 前台 SEO：布局输出 `canonical`、多语言 `hreflang`（含 `x-default`）、Open Graph / Twitter、JSON-LD；`/sitemap.xml` 按公开语言互指；`/robots.txt` 声明 sitemap 并屏蔽后台与购物车/登录/会员等私有路径。内容页用各语言的 `seo_title` / `seo_description`。私有页默认 `noindex`。
- 智能客服：官网、落地页、电商、论坛商城前台右下角（手机版避开底部导航）。复用后台 AI 设置，不接第三方客服平台。`starter` 无入口。说明见 `docs/ai-cs.md`。
- 模板中心 `/templates` 按当前站点类型列出不同目录：`starter` 仍是原行业风格演示模板；`official` 只列官网形态（默认推荐 `official-corp` 制造企业官网版式：主视觉、关于、数据、分类产品、可持续发展、新闻、联系）；`landing` 只列落地页形态（试用、活动、课程报名、表单 CTA）；`shop` 只列商城形态（默认 `shop-mall`）；`forum_shop` 只列 `forum-community`。详情预览与「应用到网站」也只接受当前类型的 slug。应用 `official-corp` 后真实官网首页与内页都会换上这套皮肤，内容仍走 CMS。
- 官网 / 落地页应用模板时，除换皮肤外还会改写对应演示内容（官网首页、栏目、产品与新闻案例、落地页首页文案与表单标题），后台仍可继续改。`starter` 应用仍主要换演示皮肤。
- 皮肤命令须使用当前类型下的 slug，例如官网 `official-corp`、落地页 `landing-trial`；演示底座仍可用 `tech-aurora`。
- 切回 `starter` 后原演示模块仍可用。`jalen:demo:strip` 只删人事 / 项目 / 博客等演示代码，保留商店、论坛、官网和落地页代码，因此在 `shop` 与 `forum_shop` 下也可以执行。

切换后执行 `php artisan optimize:clear`。种子在首次切入 official / landing / shop / forum_shop 时自动写入可演示内容。

## 论坛商城（forum_shop）

`forum_shop` 固定同时启用 `forum` 与 `shop` 两个模块，没有单独关闭商城的开关。`shop` 类型仍是纯电商，预留的 `forum` 类型保持 `reserved`。判断「正式商城前台是否启用」统一用 `AppModules::hasStorefront()`（来自 `config/jalen-site.php` 中 kind 的 `storefront`），判断论坛用 `AppModules::hasForum()`，不要再直接比较 `SiteKind::SHOP`。

- 入口：`/` 是社区门户（版块、热帖、商品推荐），`/shop` 是商城首页，其它商城地址不变。论坛路由在 `routes/front/forum.php`，前缀 `/forum`，由 `EnsureForumFront` 保证其它类型 404。`/search?type=threads|products` 切换帖子和商品搜索。
- 演示数据：先跑 `ShopSiteSeeder`，再由 `ForumShopSiteSeeder` 写入论坛数据并覆盖品牌为虚构的「Jalen社区 / Jalen Community」（400-000-3618、community@example.com）。已有版块时不会重复写入论坛内容。演示会员仍是 `buyer@example.com` / `Shop@1234`，带 500 论坛积分。
- 皮肤：`forum-community`，样式 `public/css/front-forum.css`，脚本 `public/js/front-forum.js`。全站共用 `front/forum/layout/` 下的页头页脚。商城页面额外加载 `front-mall.css`，`jf-skin-mall` 只挂在 `.jf-forum-mall` 内容容器上；是否属于商城页由 `ForumLayout::isMallPage()` 决定。
- 账号：复用 `customers` 与 `shop` guard，论坛资料在一对一的 `forum_profiles`，老会员首次进入自动补建。注册手机号选填、可填用户名，带蜜罐字段和每 IP 每小时 5 次限制。同邮箱的游客记录不能直接认领，系统会发送邮件链接，验证后设置密码（与纯 `shop` 共用 `ShopRegistration`）。
- 论坛：版块树最多三层（分区不能直接发帖），主题分类、主题与楼层、Markdown 正文（`ForumContent` 禁用原始 HTML，图片仅限本站 `/forum/img/`、`/storage/`、`/images/`）、引用、编辑删除、图片上传、点赞、收藏、投票、签到、举报、通知。用户组按经验升级并控制浏览、发帖、回复、上传和每日上限；版块可设访问权限。版主在前台置顶、加精、关闭、移动、删除、审核，操作写入 `forum_moderation_logs`。
- 商品类型：`products.product_kind` 默认 `physical`，另有 `virtual`、`membership`、`paid_thread`。含数字商品的订单必须登录、不支持货到付款，数字商品不支持拼团。实物与数字商品可以同单结算：有实物时需要地址，运费只按实物小计计算；数字部分付款后立即交付，实物部分继续发货。`order_items.product_kind` 保存下单时的类型。`ShopFulfillment` 按 `FulfillmentRegistry` 登记的策略幂等交付，交付失败记录在 `shop_digital_deliveries` 并可重试。售后可指定单个订单行退款，只撤销该行权益，并按比例退回抵扣的积分、回收已发放的奖励。混合订单在发货前也可单独退实物行。卡密和虚拟内容需买家点击查看；退款时按 `code_refund_policy`（全局或商品级）作废或回库，已查看的卡密一律作废。
- 会员：`forum_membership_plans` 配置时长、论坛用户组、商城折扣和免费阅读付费帖，同套餐续期顺延，到期按 `ends_at` 自动失效。同时持有多个套餐时按 `priority` 高者生效，选取顺序统一用 `ForumMemberships::orderByPrecedence()`。商城会员组、会员套餐和论坛等级映射的折扣只取最优一档，不叠加。
- 付费帖：每个付费帖对应一个隐藏商品 `forum-thread-{id}`，走现有结算。未购买者只拿到预览；列表、搜索、JSON-LD 只用 `excerpt`，引用只存帖子 ID，通知不存正文。作者分成按实付比例进入作者钱包余额，退款时扣回，收不回的部分记入 `customers.forum_income_debt` 并从后续分成抵扣。论坛上传的图片存在私有磁盘，经 `/forum/img/{file}` 输出：付费帖、受限版块和有阅读权限的帖子里的图片只对能阅读正文的人开放，预览图和公开帖图片公开。每人每天最多上传 100 张，单边不超过 8000 像素。`forum_image_usages` 只记录上传者本人的引用，别人转贴地址不会改变可见范围。付费帖、有阅读权限的帖子和 `[hide]` 块里引用的 `/storage/`、`/images/` 图片会复制为私有论坛图片并改写引用；历史数据可执行 `php artisan forum:protect-images` 回填。作者和后台都能给付费帖改价或下架，下架后已购者仍可阅读；后台下架（`paid_admin_unlisted`）后作者不能自行恢复或改价。
- 积分：经验只用于升级；论坛积分单独记在 `forum_profiles.credit` 与 `forum_credit_logs`，`source_key` 唯一防重复发放，删帖可扣回积分和经验。从回收站恢复时，`ForumRewardCycle` 按轮次幂等补回当次实际扣掉的数额；再次删除只扣回补回的部分，反复删除恢复不会多得。后台「论坛设置」开关抵现、兑换比例和单笔上限。结算时先扣原有商城积分，再用论坛积分抵扣剩余金额，两套账本互不混用，取消或退款原路退回。
- 联动：主题可关联商品卡片，商品详情展示相关讨论；用户组可映射商城会员组折扣；订单完成后按金额发放论坛经验。
- 后台：`app/Filament/Resources/Forum/`（权限前缀 `forum`）与「论坛设置」页 `ForumSettingsPage`。商品编辑页可选择商品类型、填写虚拟内容或会员套餐，卡密在商品编辑页的卡密标签导入。
- 私信默认关闭（`ForumSettings` 的 `pm_enabled`）。关闭时前台入口不显示，`/forum/my/messages*` 返回 404，后台「私信举报」不可访问。已有站点若库里仍存着开启，需要在「论坛设置」里关掉。测试基类会打开私信以覆盖原有用例。
- 扩展模块：社交（`Social`：私信、关注好友、黑名单、@提醒、通知设置、在线会员、排行）、内容（`Content`：附件、草稿、标签、`[hide]` 回复可见、阅读权限 `read_exp`、编辑记录）、玩法（`Play`：勋章、道具、评分、悬赏、回收站、批量管理、导读、搜索筛选）和交易（`Commerce`：收益、付费帖管理、交付查看）。每个模块有独立的路由 `routes/front/forum/{area}.php`、文案 `lang/*/forum_{area}.php`、样式 `public/css/front-forum-{area}.css`、后台设置 `app/Filament/Support/ForumSettingsSections/` 和演示数据 `Forum{Area}Seeder`。公共流程通过 `Forum{Area}Hooks` 和视图里的 `@includeIf` 插槽接入，入口导航登记在 `ForumNav`。已上传附件的下载积分和经验门槛可由作者、版主或后台修改（`ForumAttachmentSettings`），已下载过的会员不受新条件影响；下载时价格若已上调，会提示确认而不扣积分。
- 扩展点：支付通道实现 `PaymentChannel` 并登记到 `config/shop-payments.php`；商品履约实现 `FulfillmentStrategy` 并登记到 `FulfillmentRegistry`；道具效果实现 `PropEffect` 并登记到 `PropEffects`；勋章条件实现 `MedalCondition` 并登记到 `MedalConditions`；通知类型在 `ForumNoticeType`。
- 支付：`forum_shop` 的支付统一经 `PaymentSettlement` 幂等入账（`shop_payment_intents`）。内置演示支付和钱包。演示支付默认只在 local 和 testing 环境开启，其它环境需显式设置 `SHOP_PAYMENT_DEMO_ENABLED=true`，且此时演示支付订单不产生作者分成、退款不进钱包。回调地址 `/payments/callback/{channel}`。`hmac` 通道是默认关闭的通用签名示例，需要 `SHOP_PAYMENT_HMAC_ENABLED=true` 和至少 32 位的 `SHOP_PAYMENT_HMAC_SECRET`，未对接任何真实支付平台。回调必须带 `nonce`（16–80 字符），签名字段为 `reference`、`transaction_id`、`amount`、`currency`、`status`、`timestamp`、`nonce`，请求头 `X-Payment-Signature`；缺 nonce 或重放同一 nonce 会失败。订单取消或已被其它方式支付后才到账的回调由 `LatePayments` 处理：默认（`SHOP_PAYMENT_LATE_POLICY=refund`）标记待退款；显式设为 `wallet` 时才转入会员钱包。已入钱包的迟付款也可标记退款，会扣回余额，余额不足的部分记入 `wallet_debt`；会员后续钱包入账会优先抵扣待偿，后台客户详情和异常到账列表可查看待偿金额。游客、币种不一致、未开放余额充值时的演示支付一律待退款。两种情况都会通知买家和有 `forum.view` 权限的管理员。
- 定时任务：`routes/console.php` 注册了 `forum:cancel-expired-orders`（每分钟）、`forum:retry-deliveries`（每 5 分钟）、`forum:remind-memberships`（每天）和 `forum:prune-images`（每天，清理未被引用的论坛图片），生产环境需要运行 Laravel 调度器。
- 测试：新论坛测试继承 `Tests\ForumTestCase` 或 `Tests\ForumAdminTestCase`，每个进程使用独立的临时磁盘。测试环境下 `ShopSiteSeeder` 不复制商品演示图。
