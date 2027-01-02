<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# Filament 后台（资源 / 页面 / 组件）

共 341 个 PHP 文件（Resource 子文件已按模块折叠，省 token）。

## (root) (1)

- `DemoIconAlias.php` (337)

## Clusters (13)

- `Clusters/AppCluster.php` (59) | 业务模块聚合入口（Cluster）： - 侧栏只展示聚合入口，下属 Resource /
- `Clusters/Forum/ForumCommerceCluster.php` (23)
- `Clusters/Forum/ForumContentCluster.php` (23)
- `Clusters/Forum/ForumMembersCluster.php` (25)
- `Clusters/Forum/ForumModerationCluster.php` (23)
- `Clusters/Forum/ForumPlayCluster.php` (23)
- `Clusters/Forum/ForumStructureCluster.php` (23)
- `Clusters/Shop/ShopCatalogCluster.php` (23)
- `Clusters/Shop/ShopCustomersCluster.php` (25)
- `Clusters/Shop/ShopDistributionCluster.php` (28)
- `Clusters/Shop/ShopFulfillmentCluster.php` (23)
- `Clusters/Shop/ShopMarketingCluster.php` (23)
- `Clusters/Shop/ShopOrdersCluster.php` (23)

## Concerns (6)

- `Concerns/GatesAiCs.php` (25)
- `Concerns/GatesAppModule.php` (56) | 业务模块 Resource：按 AppModules 决定是否被 Panel 发现，RB
- `Concerns/GatesDemoDashboard.php` (39) | 演示模块仪表盘：归入对应侧栏分组（避免与首页「仪表盘」并列），按 {$demoGroup
- `Concerns/HasDemoResourceLabels.php` (59) | 演示 Resource 公共能力： - 导航 / 模型标签走 lang/admin.ph
- `Concerns/HasTranslatedRelationTitle.php` (34) | RelationManager 标签页标题与 Create/空状态等用的 modelLa
- `Concerns/SyncsFrontI18n.php` (46)

## Exports (2)

- `Exports/Blog/AuthorExporter.php` (42)
- `Exports/Shop/BrandExporter.php` (39)

## Imports (2)

- `Imports/Blog/CategoryImporter.php` (62)
- `Imports/Shop/CategoryImporter.php` (70)

## Pages (14)

- `Pages/AiCsSettingsPage.php` (116)
- `Pages/Auth/EditProfile.php` (186) | 当前管理员资料页：username 登录 + 头像；密码走 StrongPassword
- `Pages/Auth/Login.php` (32)
- `Pages/CmsProfileSettings.php` (129)
- `Pages/Dashboard.php` (57) | 默认首页：对齐 filamentphp/demo 5.x Dashboard（Accou
- `Pages/DistDashboardPage.php` (58)
- `Pages/DistSettingsPage.php` (157) | 纯商城分销总设置页。
- `Pages/ForumSettingsPage.php` (153)
- `Pages/FrontLocaleSettings.php` (159)
- `Pages/HrDashboard.php` (54)
- `Pages/ShopDashboard.php` (96)
- `Pages/ShopFinance.php` (96)
- `Pages/SiteKindSettings.php` (179)
- `Pages/Welcome.php` (22) | 兼容旧收藏夹 /welcome：直接 302 到首页「仪表盘」，不再维护第二份欢迎页。

## Support (13)

- `Support/ForumAdmin.php` (213) | 论坛后台共用的字段、列与管理动作。
- `Support/ForumCommerceAdmin.php` (142)
- `Support/ForumExtensionResource.php` (36) | 论坛扩展后台资源：$labelKey 指向扩展语言文件中的完整键。
- `Support/ForumPlayAdmin.php` (166) | 互动扩展的后台字段与动作，主题和回复资源只在此接入。
- `Support/ForumSettingsSections/CommerceSettings.php` (58)
- `Support/ForumSettingsSections/ContentSettings.php` (42)
- `Support/ForumSettingsSections/PlaySettings.php` (29)
- `Support/ForumSettingsSections/SocialSettings.php` (34)
- `Support/FrontI18nForm.php` (287) | 后台多语言表单门面：委托至 I18nSpecs / I18nPayloadCodec /
- `Support/I18n/I18nPayloadCodec.php` (209) | 多语言 JSON 载荷与统计行编解码器。
- `Support/I18n/I18nSpecs.php` (136) | 后台多语言表单字段定义（单一真源）。
- `Support/I18n/LandingI18nAdapter.php` (271) | 落地页 blocks 结构的多语言表单 Schema 与打包/解包适配器。
- `Support/ManageForumRecords.php` (23)

## Widgets (19)

- `Widgets/BudgetBurnRateChart.php` (74)
- `Widgets/CustomerGrowthChart.php` (70)
- `Widgets/CustomerSegmentsChart.php` (83)
- `Widgets/DepartmentLeaveLoadChart.php` (49)
- `Widgets/DistributionRegionRankingWidget.php` (56)
- `Widgets/DistributionStatsWidget.php` (73)
- `Widgets/FeaturesOverview.php` (240)
- `Widgets/FlaggedOrders.php` (69)
- `Widgets/ForumStats.php` (41)
- `Widgets/FrontDeskStats.php` (62)
- `Widgets/OrderValueDistributionChart.php` (96)
- `Widgets/OrdersYearOverYearChart.php` (82)
- `Widgets/ProductMarginAnalysisChart.php` (56)
- `Widgets/ProjectHealthChart.php` (69)
- `Widgets/RecentDrafts.php` (100)
- `Widgets/ShopKpisStats.php` (143)
- `Widgets/TopProductsByRevenueChart.php` (74)
- `Widgets/UtilizationRateChart.php` (68)
- `Widgets/WorkforceInsightsStats.php` (64)

## Resources (65 个资源模块)

- `Resources/AiCs/Documents/AiCsDocumentResource.php` (138) → CreateAiCsDocument, ListAiCsDocuments, ViewAiCsDocument
- `Resources/AiCs/Faqs/AiCsFaqResource.php` (111) → CreateAiCsFaq, EditAiCsFaq, ListAiCsFaqs
- `Resources/AiCs/Sessions/AiCsSessionResource.php` (94) → ListAiCsSessions, ViewAiCsSession
- `Resources/Blog/Authors/AuthorResource.php` (63) → ManageAuthors, AuthorForm, AuthorsTable
- `Resources/Blog/Categories/CategoryResource.php` (69) → ManageCategories, CategoryForm, CategoryInfolist, CategoriesTable
- `Resources/Blog/Posts/PostResource.php` (124) → CreatePost, EditPost, ListPosts, ManagePostComments, ViewPost, PostForm, PostInfolist, PostsTable
- `Resources/Cms/Articles/ArticleResource.php` (174) → CreateArticle, EditArticle, ListArticles
- `Resources/Cms/Cases/CaseResource.php` (134) → CreateCase, EditCase, ListCases
- `Resources/Cms/Channels/ChannelResource.php` (115) → ManageChannels
- `Resources/Cms/Inquiries/InquiryResource.php` (125) → ListInquiries, ViewInquiry
- `Resources/Cms/Links/LinkResource.php` (92) → ManageLinks
- `Resources/Cms/Pages/CmsPageResource.php` (161) → CreateCmsPage, EditCmsPage, ListCmsPages
- `Resources/Cms/ProductCategories/ProductCategoryResource.php` (101) → ManageProductCategories
- `Resources/Cms/Products/CmsProductResource.php` (178) → CreateCmsProduct, EditCmsProduct, ListCmsProducts
- `Resources/Forum/Attachments/AttachmentsResource.php` (135) → ManageAttachments
- `Resources/Forum/Boards/ForumBoardResource.php` (110) → ManageForumBoards
- `Resources/Forum/Deliveries/DeliveriesResource.php` (96) → ManageDeliveries
- `Resources/Forum/Groups/ForumGroupResource.php` (101) → ManageForumGroups
- `Resources/Forum/LatePayments/LatePaymentsResource.php` (126) → ManageLatePayments
- `Resources/Forum/Medals/MedalsResource.php` (93) → ManageMedals
- `Resources/Forum/MembershipPlans/ForumMembershipPlanResource.php` (112) → ManageForumMembershipPlans
- `Resources/Forum/MessageReports/MessageReportsResource.php` (191) → ManageMessageReports
- `Resources/Forum/ModerationLogs/ForumModerationLogResource.php` (83) → ManageForumModerationLogs
- `Resources/Forum/Moderators/ForumModeratorResource.php` (73) → ManageForumModerators
- `Resources/Forum/Posts/ForumPostResource.php` (100) → ManageForumPosts
- `Resources/Forum/Profiles/ForumProfileResource.php` (124) → ManageForumProfiles
- `Resources/Forum/PropLogs/PropLogsResource.php` (80) → ManagePropLogs
- `Resources/Forum/Props/PropsResource.php` (100) → ManageProps
- `Resources/Forum/Purchases/ForumPurchaseResource.php` (80) → ManageForumPurchases
- `Resources/Forum/Ratings/RatingsResource.php` (76) → ManageRatings
- `Resources/Forum/Reports/ForumReportResource.php` (126) → ManageForumReports
- `Resources/Forum/Revisions/RevisionsResource.php` (87) → ManageRevisions
- `Resources/Forum/SensitiveWords/ForumSensitiveWordResource.php` (68) → ManageForumSensitiveWords
- `Resources/Forum/Tags/TagsResource.php` (100) → ManageTags
- `Resources/Forum/ThreadTypes/ForumThreadTypeResource.php` (80) → ManageForumThreadTypes
- `Resources/Forum/Threads/ForumThreadResource.php` (123) → ManageForumThreads
- `Resources/Forum/UserMedals/UserMedalsResource.php` (78) → ManageUserMedals
- `Resources/HR/Departments/DepartmentResource.php` (71) → ManageDepartments, EmployeesRelationManager, DepartmentForm, DepartmentsTable
- `Resources/HR/Employees/EmployeeResource.php` (117) → CreateEmployee, EditEmployee, ListEmployees, LeaveRequestsRelationManager, TimesheetsRelationManager, EmployeeForm, EmployeesTable, EmployeeStats
- `Resources/HR/Expenses/ExpenseResource.php` (93) → CreateExpense, EditExpense, ListExpenses, ViewExpense, ExpenseForm, ExpenseInfolist, ExpensesTable, ExpenseStats
- `Resources/HR/LeaveRequests/LeaveRequestResource.php` (83) → CreateLeaveRequest, EditLeaveRequest, ListLeaveRequests, ViewLeaveRequest, LeaveRequestForm, LeaveRequestInfolist, LeaveRequestsTable
- `Resources/HR/Projects/ProjectResource.php` (114) → CreateProject, EditProject, ListProjects, ViewProject, TasksRelationManager, TimesheetsRelationManager, ProjectForm, ProjectInfolist, ProjectsTable, ProjectStats
- `Resources/HR/Tasks/TaskResource.php` (77) → CreateTask, EditTask, ListTasks, TaskForm, TasksTable
- `Resources/HR/Timesheets/TimesheetResource.php` (75) → CreateTimesheet, EditTimesheet, ListTimesheets, TimesheetForm, TimesheetsTable, TimesheetStats
- `Resources/Landing/Leads/LeadResource.php` (112) → ListLeads, ViewLead
- `Resources/Landing/Pages/LandingPageResource.php` (250) → CreateLandingPage, EditLandingPage, ListLandingPages
- `Resources/Shop/AfterSales/ShopAfterSaleResource.php` (106) → EditShopAfterSale, ListShopAfterSales
- `Resources/Shop/Articles/ShopArticleResource.php` (89) → CreateShopArticle, EditShopArticle, ListShopArticles
- `Resources/Shop/Attributes/ShopAttributeResource.php` (78) → CreateShopAttribute, EditShopAttribute, ListShopAttributes
- `Resources/Shop/Banners/ShopBannerResource.php` (105) → CreateShopBanner, EditShopBanner, ListShopBanners
- `Resources/Shop/Brands/BrandResource.php` (80) → CreateBrand, EditBrand, ListBrands, AddressesRelationManager, ProductsRelationManager, BrandForm, BrandsTable
- `Resources/Shop/Categories/CategoryResource.php` (78) → CreateCategory, EditCategory, ListCategories, ProductsRelationManager, CategoryForm, CategoriesTable
- `Resources/Shop/Coupons/ShopCouponResource.php` (92) → CreateShopCoupon, EditShopCoupon, ListShopCoupons
- `Resources/Shop/CustomerGroups/ShopCustomerGroupResource.php` (101) → CreateShopCustomerGroup, EditShopCustomerGroup, ListShopCustomerGroups
- `Resources/Shop/Customers/CustomerResource.php` (96) → CreateCustomer, EditCustomer, ListCustomers, AddressesRelationManager, PaymentsRelationManager, CustomerForm, CustomersTable
- `Resources/Shop/Distribution/DistWithdrawalResource.php` (163) → ManageDistAgentLevels, ManageDistApplications, ManageDistCommissions, ManageDistDividendPools, ManageDistMembers, ManageDistRegionAgents, ManageDistRegions, ManageDistRiskFlags, ManageDistTaxProfiles, ManageDistWithdrawals
- `Resources/Shop/Freight/ShopFreightResource.php` (79) → CreateShopFreight, EditShopFreight, ListShopFreight
- `Resources/Shop/Groups/ShopGroupResource.php` (85) → EditShopGroup, ListShopGroups
- `Resources/Shop/Orders/OrderResource.php` (131) → CreateOrder, EditOrder, ListOrders, CommissionsRelationManager, DeliveriesRelationManager, PaymentsRelationManager, OrderEditGuard, OrderForm, OrdersTable, OrderStats
- `Resources/Shop/PickupStores/ShopPickupStoreResource.php` (83) → CreateShopPickupStore, EditShopPickupStore, ListShopPickupStores
- `Resources/Shop/Products/ProductResource.php` (126) → CreateProduct, EditProduct, ListProducts, CommentsRelationManager, SkusRelationManager, VirtualCodesRelationManager, ProductForm, ProductKindSection, ProductsTable, ProductStats
- `Resources/Shop/RmaReasons/ShopRmaReasonResource.php` (76) → CreateShopRmaReason, EditShopRmaReason, ListShopRmaReasons
- `Resources/Shop/Seckills/ShopSeckillResource.php` (84) → CreateShopSeckill, EditShopSeckill, ListShopSeckills
- `Resources/UrlRedirects/Pages/` → ManageUrlRedirects
- `Resources/UrlRedirects/UrlRedirectResource.php/UrlRedirectResource.php` (189)
