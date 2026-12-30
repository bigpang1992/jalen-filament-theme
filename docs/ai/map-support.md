<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# Support 业务服务（按子目录）

共 239 个 PHP 文件。格式：`相对路径 | 行数 | 简注`（`DATA` 表示大文件勿整读）。

## (root) (50)

- `AiWorkflow.php` (70)
- `AppModules.php` (199) | 业务模块开关：由站点类型推导，演示模块仍受 JALEN_DEMO_MODULES 总闸约
- `CmsMedia.php` (42)
- `DemoModules.php` (19) | 演示模块（商店 / 人力资源 / 项目 / 博客）总开关。 兼容旧入口：JALEN_DE
- `FrontBrand.php` (18)
- `FrontDoctorChecks.php` (121) | 宿主侧上线检查：演示会员口令与海外/双市场生产基线。由 AppServiceProvid
- `FrontJsonLd.php` (337) | 内容页与全站结构化数据（JSON-LD）构建器。 子页把返回值赋给布局的 $jsonLd
- `FrontLocale.php` (513) | 前台独立 locale（与后台 AdminLocale / jalen_admin_lo
- `FrontNav.php` (155)
- `FrontNotify.php` (132) | 官网留言 / 落地页线索。 发信读站点设置：notify_enabled、notify_
- `FrontSearch.php` (68)
- `FrontSeo.php` (215) | 前台 SEO 辅助：canonical / robots / Open Graph 语言
- `FrontSkin.php` (101) | 把模板中心的预览样例提升为可应用到真实站点的皮肤。
- `FrontSlug.php` (21)
- `FrontTemplates.php` (372)
- `FrontVisualEdit.php` (26) | 前台可视化编辑埋点。未开启时不输出属性。
- `GlobalSearch.php` (79) | 基于 Laravel Scout（默认 database 驱动）的跨模块统一检索服务。
- `LandingDemo.php` (991) | [DATA] 落地页演示区块与配图。后台仍可改文案和路径。
- `LandingMedia.php` (31)
- `MarketRegion.php` (73) | 市场区域与海外合规辅助（默认值读 config/market.php，可通过 Penna
- `OfficialCatalog.php` (551) | 官网默认演示目录：制造型化工企业结构。品牌、地址与联系方式均为虚构演示信息。
- `OfficialCatalogI18n.php` (686) | [DATA] 官网默认演示内容的多语言稿。zh_CN 以 OfficialCatalog 主字段为准。
- `OfficialPageCopy.php` (312) | 官网 / 落地页基础页面文案真源（7 语）。 仅使用标准富文本语义 HTML（h2/h3
- `OfficialPlaceholder.php` (152)
- `SeoImageName.php` (154) | 通用图片 SEO 文件名与 Alt 生成器（无状态）。 规则： 1. 用「标题关键词 +
- `ShopArticleCopy.php` (484) | 商城 / 论坛商城基础文章与帮助中心文案真源（7 语）。 仅使用标准富文本语义 HTML
- `ShopCart.php` (280)
- `ShopCatalog.php` (584) | 电商演示目录。品牌与商品均为虚构，不复用官网 CMS 产品。
- `ShopCheckout.php` (557)
- `ShopCheckoutIdempotency.php` (145) | 结算幂等：会话内复用已签发键，缓存原子占位，订单表唯一哈希兜底。
- `ShopCouponBook.php` (156)
- `ShopDemoAccount.php` (12) | 商城演示会员。生产环境若仍使用该口令，jalen:doctor 会告警。
- `ShopFreight.php` (36)
- `ShopMember.php` (41)
- `ShopMoney.php` (50)
- `ShopNotifier.php` (43) | 下单成功与发货状态变更时通知会员邮箱。不接短信、不接真实支付。
- `ShopPasswordReset.php` (102) | 正式路径：一次性邮件重置链接。 演示路径：local（或 SHOP_PASSWORD_R
- `ShopPlaceholder.php` (193)
- `ShopPoints.php` (69)
- `ShopPolicyCopy.php` (396) | 商城 / 论坛商城基础页面与法务文案（关于我们、配送说明、隐私政策、使用条款，7 语）。
- `ShopRecent.php` (37)
- `ShopWallet.php` (91)
- `SiteAdminMenus.php` (439) | 把当前站点模块的后台入口写入 admin_menu，并按启用状态切换显示。 自定义菜单（
- `SiteKind.php` (105)
- `SiteRoles.php` (386) | 按当前站点类型幂等补齐默认角色及其默认权限与菜单。 已有角色且已配置过权限/菜单时不会覆
- `SiteRuntime.php` (152) | 切换站点类型 / 皮肤 / 落地页首页，并同步权限点。
- `SiteSeeder.php` (49)
- `TableExists.php` (39) | 同请求内记住 Schema::hasTable，避免反复打 information_sc
- `TemplateApplier.php` (563) | 把当前站点类型的模板写入真实 CMS / 落地页内容，后台仍可继续改。
- `ZhTw.php` (110) | 简体源文案转台湾繁体（字形 + 常用词），避免 zh_TW 直接回退简体。

## AiCs (16)

- `AiCs/AiCsAsk.php` (122)
- `AiCs/AiCsChunker.php` (72)
- `AiCs/AiCsDocuments.php` (204)
- `AiCs/AiCsEmbedder.php` (125)
- `AiCs/AiCsGate.php` (43)
- `AiCs/AiCsHandoff.php` (68)
- `AiCs/AiCsLiveIndex.php` (332)
- `AiCs/AiCsPlainText.php` (33)
- `AiCs/AiCsPrivateFacts.php` (72)
- `AiCs/AiCsRateLimit.php` (40)
- `AiCs/AiCsRetriever.php` (202)
- `AiCs/AiCsSessions.php` (132)
- `AiCs/AiCsSettings.php` (89)
- `AiCs/AiCsTextExtract.php` (243)
- `AiCs/AiCsVectorStore.php` (89)
- `AiCs/AiCsWidget.php` (29)

## Feedback (7)

- `Feedback/FormDecorator.php` (308) | 把字段错误和已填内容写回提交失败的表单。
- `Feedback/FormScanner.php` (166) | 扫描页面里的表单与控件位置。
- `Feedback/FrontFeedback.php` (184) | 汇总前台闪存提示与表单错误。
- `Feedback/FrontFeedbackPage.php` (84) | 在布局输出前统一注入提示与字段错误。
- `Feedback/FrontFields.php` (119) | 前台表单字段的展示名称与输入类型，文案在 lang/{locale}/front_fee
- `Feedback/FrontValidator.php` (97) | 只在前台路由生效，保证提示里不出现原始字段名。
- `Feedback/HtmlTag.php` (80) | 只改写单个开始标签的属性，不重排其余 HTML。

## Forum (84)

- `Forum/Content/ForumAttachmentDownloads.php` (130)
- `Forum/Content/ForumAttachmentFile.php` (84)
- `Forum/Content/ForumAttachmentSettings.php` (89) | 修改已上传附件的下载条件。已下载过的会员保留原有下载记录，不受影响。
- `Forum/Content/ForumAttachments.php` (176)
- `Forum/Content/ForumContentHooks.php` (99) | 内容扩展的接入点，由发帖流程与主题页调用。
- `Forum/Content/ForumContentInput.php` (51)
- `Forum/Content/ForumContentView.php` (86)
- `Forum/Content/ForumDrafts.php` (131)
- `Forum/Content/ForumFileCleanup.php` (33)
- `Forum/Content/ForumHiddenContent.php` (110) | [hide]...[/hide] 语法解析。未闭合的块一直隐藏到正文结尾。
- `Forum/Content/ForumImageCopier.php` (172) | 把公开图片复制为会员名下的私有论坛图片，同一会员相同内容只存一份。
- `Forum/Content/ForumMarkdownImages.php` (184) | 在 Markdown 原文中定位图片写法（内联、引用式、折叠式、简写式）。
- `Forum/Content/ForumPostRenderer.php` (65)
- `Forum/Content/ForumProtectedImages.php` (258) | 受保护正文中的公开图片一律换成私有论坛图片。
- `Forum/Content/ForumPublicImageSource.php` (105) | 只读取 /storage/ 与 /images/ 目录内的真实图片。
- `Forum/Content/ForumRevisions.php` (82)
- `Forum/Content/ForumTags.php` (188)
- `Forum/Content/ForumThreadContent.php` (105) | 主题级内容设置：阅读权限、预览、标签、草稿与回复图片加固。
- `Forum/ForumAccess.php` (305)
- `Forum/ForumActor.php` (14)
- `Forum/ForumAuthorIncome.php` (62) | 作者分成。退款时余额不足的部分记为欠款，从后续分成中抵扣。
- `Forum/ForumBoards.php` (95) | 版块树规模有限，同请求内一次读入后在内存中组装。
- `Forum/ForumCatalog.php` (109) | 论坛商城演示品牌与数字商品的多语言文案。
- `Forum/ForumComposeExtras.php` (28) | 发帖、回复与编辑时的扩展字段。null 表示本次提交未携带该字段，保持原值。
- `Forum/ForumContent.php` (226) | 论坛正文以 Markdown 原文存储，渲染时禁用原始 HTML，图片只允许本站地址。
- `Forum/ForumCounters.php` (93) | 冗余计数只统计已发布内容。
- `Forum/ForumDiscounts.php` (42) | 论坛等级映射的商城会员组折扣与会员套餐折扣，取最优一档，不叠加。
- `Forum/ForumEngagement.php` (164)
- `Forum/ForumFeed.php` (144) | 前台列表查询。列表只读取摘要列，不加载正文。
- `Forum/ForumFilter.php` (54)
- `Forum/ForumImageJanitor.php` (108) | 清理没有被帖子、草稿或编辑记录引用的论坛图片。
- `Forum/ForumImages.php` (294) | 论坛上传图片统一放在私有磁盘，经 /forum/img/ 按引用位置鉴权输出。 只有上传
- `Forum/ForumLayout.php` (24)
- `Forum/ForumMemberships.php` (211)
- `Forum/ForumModeration.php` (285)
- `Forum/ForumNav.php` (68) | 论坛扩展入口。路由名是各扩展模块的固定契约。
- `Forum/ForumNotifier.php` (115) | 通知只记录类型与关联对象，不复制正文，避免付费内容外泄。
- `Forum/ForumPaidThreads.php` (337) | 付费帖挂一个不在商城列表展示的商品，复用结算、支付与退款流程。
- `Forum/ForumPosting.php` (387)
- `Forum/ForumProfiles.php` (159)
- `Forum/ForumRegistration.php` (70)
- `Forum/ForumRewardCycle.php` (62) | 同一奖励来源的扣回与补回交替进行。每轮使用独立的 source_key， 补回只返还上一
- `Forum/ForumRewards.php` (246) | 论坛积分与经验的独立账本。source_key 唯一，同一业务来源只记一次。
- `Forum/ForumSettings.php` (180)
- `Forum/ForumShopDemo.php` (108) | 论坛商城演示数据（全部虚构）。
- `Forum/ForumSitemap.php` (48)
- `Forum/ForumThreadInput.php` (21)
- `Forum/ForumThreadPage.php` (132) | 主题页数据。未解锁的付费帖不读取任何帖子正文。
- `Forum/Play/ForumBounties.php` (133) | 悬赏积分在发帖时从作者扣除托管，结算时以 bounty_closed_at 为唯一闸门。
- `Forum/Play/ForumBulkModeration.php` (177) | 批量管理逐项复用 ForumModeration，整批在同一事务内完成。
- `Forum/Play/ForumGuide.php` (51)
- `Forum/Play/ForumMedals.php` (127)
- `Forum/Play/ForumPlayHooks.php` (86) | 互动扩展的接入点，由发帖流程、主题页与个人主页调用。
- `Forum/Play/ForumProps.php` (235)
- `Forum/Play/ForumRatings.php` (185)
- `Forum/Play/ForumSearchFilters.php` (111)
- `Forum/Play/ForumTrash.php` (187)
- `Forum/Play/Medals/DigestCountCondition.php` (21)
- `Forum/Play/Medals/MedalCondition.php` (14)
- `Forum/Play/Medals/MedalConditions.php` (49)
- `Forum/Play/Medals/ProfileColumnCondition.php` (18)
- `Forum/Play/Props/BumpEffect.php` (35)
- `Forum/Play/Props/CheckinEffect.php` (49) | 每张补签卡补上最近一次签到之后漏掉的一天，只延续连续天数，不补发签到奖励。
- `Forum/Play/Props/HighlightEffect.php` (33)
- `Forum/Play/Props/PropEffect.php` (18)
- `Forum/Play/Props/PropEffects.php` (39)
- `Forum/Play/Props/PropToken.php` (39) | 一次性表单令牌：签名绑定会员、动作与道具，随机部分写入 forum_prop_logs.
- `Forum/Play/Props/PropUsage.php` (40)
- `Forum/Play/Props/RenameEffect.php` (49)
- `Forum/Play/Props/StickyEffect.php` (30)
- `Forum/Social/ForumFollows.php` (126)
- `Forum/Social/ForumInbox.php` (116)
- `Forum/Social/ForumMentions.php` (134)
- `Forum/Social/ForumMessagePolicy.php` (120)
- `Forum/Social/ForumMessageReports.php` (131)
- `Forum/Social/ForumMessaging.php` (140)
- `Forum/Social/ForumPresence.php` (79)
- `Forum/Social/ForumRanking.php` (23)
- `Forum/Social/ForumReaderBatch.php` (147) | 批量判断哪些会员能阅读主题正文，规则与 ForumAccess::canOpenThre
- `Forum/Social/ForumRelationList.php` (118)
- `Forum/Social/ForumRelations.php` (34)
- `Forum/Social/ForumSocialHooks.php` (50) | 社交扩展的接入点。
- `Forum/Social/ForumSocialMembers.php` (116)
- `Forum/Social/ForumSocialPreferences.php` (39)

## FrontPage (12)

- `FrontPage/AccountForum.php` (134)
- `FrontPage/AccountNav.php` (70)
- `FrontPage/AccountOrder.php` (40)
- `FrontPage/AccountPages.php` (99)
- `FrontPage/ContentCmsPages.php` (261)
- `FrontPage/ContentPages.php` (143)
- `FrontPage/ContentPreviews.php` (88)
- `FrontPage/ForumPages.php` (162)
- `FrontPage/FrontPageComposers.php` (43) | 电脑版与移动版共用的页面数据组装。
- `FrontPage/ShopListing.php` (253) | 商品列表的筛选参数、排序与筛选项。
- `FrontPage/ShopPages.php` (148)
- `FrontPage/ShopProductPage.php` (111) | 商品详情的标题、规格、价格与结构化数据。

## Mobile (4)

- `Mobile/FrontDevice.php` (117) | 只决定前台用哪套模板，不参与鉴权或业务判断。
- `Mobile/FrontView.php` (80) | 前台页面入口：front.x 在手机上对应 front.mobile.x。
- `Mobile/MobileAssets.php` (95) | 按页面挑选移动端资源。新增页面目录时在 AREAS 登记。
- `Mobile/MobileNav.php` (225) | 移动端底部导航、抽屉与页脚入口，与电脑版页头页脚保持同一批链接。

## Shop (42)

- `Shop/CustomerEmailVerification.php` (71) | 商城/论坛会员邮箱认证服务（签名链接 + 队列发信 + 重发冷却）。
- `Shop/Fulfillment/FulfillmentRegistry.php` (51)
- `Shop/Fulfillment/FulfillmentStrategy.php` (27) | 数字商品履约策略。所有方法都在调用方事务内执行。
- `Shop/Fulfillment/MembershipFulfillment.php` (51)
- `Shop/Fulfillment/PaidThreadFulfillment.php` (36)
- `Shop/Fulfillment/VirtualCodeInventory.php` (116)
- `Shop/Fulfillment/VirtualCodeStock.php` (119)
- `Shop/Fulfillment/VirtualFulfillment.php` (52)
- `Shop/Payment/AbstractChannel.php` (29)
- `Shop/Payment/DemoChannel.php` (43)
- `Shop/Payment/HmacChannel.php` (122) | 通用 HMAC-SHA256 签名通道示例，默认关闭，不对应任何真实支付机构。回调必须带
- `Shop/Payment/LatePayments.php` (189) | 订单取消或已由其它通道支付后才到账的款项处理。
- `Shop/Payment/PaymentChannel.php` (35)
- `Shop/Payment/PaymentException.php` (24)
- `Shop/Payment/PaymentInitiation.php` (14)
- `Shop/Payment/PaymentReceipt.php` (55)
- `Shop/Payment/PaymentRegistry.php` (67)
- `Shop/Payment/PaymentSettlement.php` (142) | 统一入账：先锁订单再锁支付单，(channel, transaction_id) 唯一约
- `Shop/Payment/ShopPayments.php` (133)
- `Shop/Payment/StripeChannel.php` (178) | Stripe Checkout 一次性支付通道（海外市场主力网关）。 复用统一 Paym
- `Shop/Payment/WalletChannel.php` (48)
- `Shop/ShopAfterSales.php` (133)
- `Shop/ShopCheckoutInput.php` (114) | 结算表单校验与收货信息回填。
- `Shop/ShopCsv.php` (31)
- `Shop/ShopDigital.php` (126) | 商品类型判定。非论坛商城类型一律按实物处理，保持纯电商行为不变。
- `Shop/ShopDigitalAfterSale.php` (82) | 数字商品售后规则。交付失败的行未产生内容，不受策略限制。
- `Shop/ShopForumAccount.php` (39)
- `Shop/ShopForumCheckout.php` (193) | 论坛商城对结算的扩展。论坛积分在商城积分之后、只抵扣剩余金额，两套账本互不混用。
- `Shop/ShopForumOrderActions.php` (89) | 论坛商城订单操作的响应封装与限流。
- `Shop/ShopFulfillment.php` (293) | 数字商品履约：以 orders.fulfilled_at 与 order_item_id
- `Shop/ShopGroupJoin.php` (56)
- `Shop/ShopLink.php` (27)
- `Shop/ShopOrderAllocation.php` (74) | 按订单行原价占比分摊实付金额，运费不参与分摊。
- `Shop/ShopOrderRewards.php` (166) | 按行退款时的积分退回与奖励回收。调用方须已锁定订单。
- `Shop/ShopOrderStock.php` (86)
- `Shop/ShopOrderTimeout.php` (68)
- `Shop/ShopOrderTransitions.php` (67) | 条件更新保证并发请求只有一个生效。
- `Shop/ShopRefunds.php` (84)
- `Shop/ShopRegistration.php` (82) | 商城与论坛商城共用的会员注册和游客认领。
- `Shop/ShopReviews.php` (81)
- `Shop/SocialAuthService.php` (334) | 第三方 OAuth 登录与账号绑定服务（基于 Laravel Socialite）。 优
- `Shop/StripeBillingService.php` (85) | 基于 Laravel Cashier 的海外周期订阅与账单门户服务。 与一次性订单支付通

## Templates (24)

- `Templates/ForumTemplates.php` (67) | 论坛商城皮肤。文案取自各语言 front.php 的 forum 段。
- `Templates/LandingTemplateLocales.php` (254) | [DATA] 落地页模板非中文译文。
- `Templates/LandingTemplates.php` (331) | [DATA] 落地页形态模板：试用、活动、课程报名、卖点与表单 CTA。
- `Templates/OfficialTemplateCorpLocales.php` (288) | [DATA] official-corp 制造型官网的非中文预览与写入内容。
- `Templates/OfficialTemplateLocales.php` (511) | [DATA] 官网模板非中文译文。zh_TW 由 FrontTemplates 从简体转换。
- `Templates/OfficialTemplateProducts.php` (397) | [DATA] 官网模板的产品预览与写入内容。slug 与演示种子保持一致，应用时按 slug upse
- `Templates/OfficialTemplates.php` (895) | [DATA] 官网形态模板：企业介绍、栏目、新闻、案例、联系。
- `Templates/ShopTemplates.php` (174) | 电商形态模板：PC 商城首页、分类、详情与购物流程。
- `Templates/Starter/beauty.php` (67)
- `Templates/Starter/brand.php` (66)
- `Templates/Starter/clinic.php` (71)
- `Templates/Starter/consult.php` (78)
- `Templates/Starter/edu.php` (71)
- `Templates/Starter/event.php` (67)
- `Templates/Starter/law.php` (73)
- `Templates/Starter/local.php` (73)
- `Templates/Starter/nonprofit.php` (66)
- `Templates/Starter/portfolio.php` (126)
- `Templates/Starter/realty.php` (67)
- `Templates/Starter/restaurant.php` (132)
- `Templates/Starter/saas.php` (132)
- `Templates/Starter/stay.php` (66)
- `Templates/Starter/tech.php` (195)
- `Templates/StarterTemplates.php` (51) | Starter 行业模板数据加载器：数据按行业拆分在 Starter/*.php，新增行

