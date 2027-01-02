<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# 控制器、中间件与模型

## 控制器 `app/Http/Controllers/` (49)

- ****Controller, PaymentCallbackController
- **Front: **AiCsController, AiWorkflowController, CatalogController, CmsController, HasShopCatalogQueries, CustomerEmailVerificationController, ForumDeliveryController, ForumPaidThreadController, ForumAttachmentController, ForumDraftController, ForumRevisionController, ForumTagController, ForumAccountController, ForumComposeController, ForumController, ForumEngageController, ForumHomeController, ForumImageController, ForumModerationController, ForumSearchController, ForumThreadController, ForumBountyController, ForumGuideController, ForumMedalController, ForumPropController, ForumRatingController, ForumTrashController, ForumMemberDirectoryController, ForumMessageController, ForumRelationController, ForumSocialSettingsController, HomeController, LandingController, PrivacyConsentController, RobotsController, SaveLandingHeroCopy, SaveOfficialHomeCopy, ShopAccountController, ShopCartController, ShopCatalogController, ShopContentController, ShopDistributionController, ShopOrderController, SitemapController, SocialAuthController, TemplateController, ViewModeController

## 中间件 `app/Http/Middleware/` (13)

- ****ApplyUrlRedirect, AttachRequestContext, DetectFrontDevice, EnsureForumFront, EnsureForumMessages, EnsureFrontModule, EnsureShopFront, EnsureShopMember, EnsureStarterGuide, FrontMaintenance, NormalizeUrl, SetFrontLocale, TrackFrontFormFeedback

## Eloquent 模型 `app/Models/` (125)

- ****Address, Comment, SiteRuntime, UrlRedirect, User
- **AiCs: **AiCsChunk, AiCsDocument, AiCsFaq, AiCsMessage, AiCsSession, AiCsSetting
- **Blog: **Author, Post, PostCategory
- **Cms: **CmsArticle, CmsCase, CmsChannel, CmsInquiry, CmsLink, CmsPage, CmsProduct, CmsProductCategory, CmsProfile
- **Concerns: **HasFrontI18n
- **Distribution: **DistAccount, DistAgentLevel, DistAgreement, DistApplication, DistDividendAllocation, DistDividendPool, DistLedgerLog, DistMemberStat, DistOrderCommission, DistRegion, DistRegionAgent, DistRelationLog, DistRiskFlag, DistSetting, DistTaxProfile, DistTreePath, DistWithdrawal
- **Forum: **ForumAttachment, ForumAttachmentDownload, ForumAuthorAccount, ForumBlock, ForumBoard, ForumConversation, ForumConversationMember, ForumCreditLog, ForumDraft, ForumExpLog, ForumFavorite, ForumFollow, ForumGroup, ForumImage, ForumImageUsage, ForumLike, ForumMedal, ForumMembership, ForumMembershipPlan, ForumMessage, ForumMessageReport, ForumModerationLog, ForumModerator, ForumNotification, ForumPollOption, ForumPollVote, ForumPost, ForumPostRevision, ForumProfile, ForumProp, ForumPropLog, ForumRating, ForumReport, ForumSensitiveWord, ForumSetting, ForumTag, ForumThread, ForumThreadPurchase, ForumThreadType, ForumUserMedal, ForumUserProp
- **HR: **Department, Employee, Expense, ExpenseLine, LeaveRequest, Project, Task, Timesheet
- **Landing: **LandingLead, LandingPage
- **Shop: **Brand, Customer, CustomerSocialAccount, Order, OrderAddress, OrderItem, Payment, Product, ProductCategory, ProductSku, ShopAddress, ShopAfterSale, ShopArticle, ShopAttribute, ShopBanner, ShopCoupon, ShopCouponUsage, ShopCustomerGroup, ShopDigitalDelivery, ShopFavorite, ShopFreightTemplate, ShopGroup, ShopGroupMember, ShopOrderTrace, ShopPaymentIntent, ShopPickupStore, ShopPointLog, ShopProductAttribute, ShopRmaReason, ShopSeckill, ShopVirtualCode, ShopWalletAccount, ShopWalletLog

## Artisan 命令 `app/Console/` (15)

- **Commands: **AiCsReindexCommand, BackfillPhase3LedgersCommand, DemoStripCommand, DistributionImportRegionsCommand, DistributionRebuildStatsCommand, DistributionReconcileCommand, DistributionReconcileLevelsCommand, DistributionSettleCommand, ForumCancelExpiredOrders, ForumProtectImages, ForumPruneImages, ForumRemindMemberships, ForumRetryDeliveries, SiteKindCommand, SiteSkinCommand

