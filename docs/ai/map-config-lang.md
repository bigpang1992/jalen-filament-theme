<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# 配置、语言与测试索引

## config/（自定义重点）

- `config/ai-cs.php` | 23
- `config/app.php` | 130
- `config/auth.php` | 140
- `config/broadcasting.php` | 83
- `config/cache.php` | 109
- `config/captcha.php` | 65
- `config/cashier.php` | 131
- `config/database.php` | 175
- `config/filesystems.php` | 81
- `config/front-mobile.php` | 16
- `config/jalen-foundation.php` | 53
- `config/jalen-site.php` | 109
- `config/livewire.php` | 283
- `config/logging.php` | 141
- `config/mail.php` | 117
- `config/market.php` | 27
- `config/pennant.php` | 45
- `config/pulse.php` | 237
- `config/queue.php` | 113
- `config/reverb.php` | 104
- `config/sanctum.php` | 88
- `config/scout.php` | 266
- `config/security.php` | 189
- `config/seo.php` | 63
- `config/services.php` | 69
- `config/session.php` | 218
- `config/shop-payments.php` | 47
- `config/social-auth.php` | 75
- `config/telescope.php` | 213

## lang/（7 语结构相同，改键须全语言同步；检查：`php scripts/check-arch.php --lang`）

文件：admin, auth, distribution, forum_commerce, forum_common, forum_content, forum_play, forum_social, front, front_ai_cs, front_feedback, front_mobile, front_mobile_account, front_mobile_content, front_mobile_forum, front_mobile_shop, pagination, passwords, validation
语言：ar, de, en, es, fr, ja, zh_CN, zh_TW

## tests/

- `tests/Feature/AdminDeskTest.php`
- `tests/Feature/AdminLoginPageTest.php`
- `tests/Feature/AdminUserBulkDeleteTest.php`
- `tests/Feature/AiCustomerServiceTest.php`
- `tests/Feature/ArchitectureBoundariesTest.php`
- `tests/Feature/BusinessEventLoggerTest.php`
- `tests/Feature/CustomerEmailVerificationTest.php`
- `tests/Feature/Demo/DemoResourcePermissionsTest.php`
- `tests/Feature/EloquentFeaturesTest.php`
- `tests/Feature/ForumAdminTest.php`
- `tests/Feature/ForumCommerceTest.php`
- `tests/Feature/ForumContentAdminTest.php`
- `tests/Feature/ForumContentAttachmentTest.php`
- `tests/Feature/ForumContentImageTest.php`
- `tests/Feature/ForumContentTest.php`
- `tests/Feature/ForumHardeningTest.php`
- `tests/Feature/ForumImageTest.php`
- `tests/Feature/ForumPlayAdminTest.php`
- `tests/Feature/ForumPlayModerationTest.php`
- `tests/Feature/ForumPlayPropTest.php`
- `tests/Feature/ForumPlayTest.php`
- `tests/Feature/ForumReviewFixTest.php`
- `tests/Feature/ForumShopTest.php`
- `tests/Feature/ForumSocialAdminTest.php`
- `tests/Feature/ForumSocialDirectoryTest.php`
- `tests/Feature/ForumSocialMentionsTest.php`
- `tests/Feature/ForumSocialMessagesTest.php`
- `tests/Feature/ForumSocialRelationsTest.php`
- `tests/Feature/ForumTradeAdminTest.php`
- `tests/Feature/ForumTradeFixTest.php`
- `tests/Feature/ForumTradePaymentTest.php`
- `tests/Feature/ForumTradeTest.php`
- `tests/Feature/ForumTrashRewardTest.php`
- `tests/Feature/FrontFeedbackTest.php`
- `tests/Feature/FrontI18nAdminTest.php`
- `tests/Feature/FrontLocaleTest.php`
- `tests/Feature/FrontPagesTest.php`
- `tests/Feature/FrontSeoKindTest.php`
- `tests/Feature/InventoryHardeningTest.php`
- `tests/Feature/LaravelPackagesIntegrationTest.php`
- `tests/Feature/Mobile/AccountMobileTest.php`
- `tests/Feature/Mobile/ContentMobileTest.php`
- `tests/Feature/Mobile/ForumMobileTest.php`
- `tests/Feature/Mobile/FrontDeviceTest.php`
- `tests/Feature/Mobile/ShopMobileTest.php`
- `tests/Feature/OfficialCmsTest.php`
- `tests/Feature/OverseasFeaturesTest.php`
- `tests/Feature/Phase3LedgerBackfillTest.php`
- `tests/Feature/RoleClusterSubMenuTest.php`
- `tests/Feature/SecurityHardeningTest.php`
- `tests/Feature/SeoEnhancementsTest.php`
- `tests/Feature/ShopCheckoutIdempotencyTest.php`
- `tests/Feature/ShopDistributionEnhancementsTest.php`
- `tests/Feature/ShopDistributionP2Test.php`
- `tests/Feature/ShopDistributionTest.php`
- `tests/Feature/ShopStoreTest.php`
- `tests/Feature/SiteKindTemplatesTest.php`
- `tests/Feature/SiteModuleRbacSyncTest.php`
- `tests/Feature/SiteModulesTest.php`
- `tests/Feature/SiteRolesSyncTest.php`
- `tests/Feature/SocialAuthTest.php`
- `tests/Feature/StripePaymentChannelTest.php`
- `tests/Feature/SuperAdminResourceEditTest.php`
- `tests/Feature/TechnicalDebtHardeningTest.php`
- `tests/ForumAdminTestCase.php`
- `tests/ForumTestCase.php`
- `tests/MobileTestCase.php`
- `tests/TestCase.php`
- `tests/Unit/AdminAvatarTest.php`
- `tests/Unit/AdminImageOrientationStoreTest.php`
- `tests/Unit/AiCsSupportTest.php`
- `tests/Unit/ExampleTest.php`
- `tests/Unit/ImageUploadStyleTest.php`
- `tests/Unit/JalenSelectTest.php`
- `tests/Unit/JalenStyleThemeTest.php`
- `tests/Unit/JpegExifOrientationTest.php`
- `tests/Unit/MetadataStripperTest.php`
- `tests/Unit/RichEditorVideoHtmlTest.php`
- `tests/Unit/ServerSnapshotTest.php`
