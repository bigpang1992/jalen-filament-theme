<!-- 由 scripts/gen-codemap.php 生成，勿手改；更新：composer codemap -->

# 主题与 Foundation 包（通用能力）

共 168 个 PHP 文件。格式：`相对路径 | 行数 | 简注`（`DATA` 表示大文件勿整读）。

## (root) (32)

- `ButtonRole.php` (50) | Jalen 按钮角色（JL-BTN-*）。 与 ComponentCatalog 一一对
- `Buttons.php` (105) | Jalen 按钮契约（主题级真源）。 可打包复用：所有 Action 外观经此入口统一 
- `ComponentCatalog.php` (566) | [DATA] Soft+Compact 组件目录：唯一编号真源。 后续开发可直接说「用 JL-FIEL
- `ComponentCatalogExtras.php` (53) | 组件库扩展条目（徽章 / 通知反馈 / 弹层抽屉 / 导航布局），避免 Componen
- `DcatColors.php` (375) | Dcat Admin 2.x 色板全量移植（对照 src/Color.php + the
- `FormActions.php` (48) | Jalen 表单底栏动作编排（依赖 Buttons 契约）。 三颗都有底色，只靠色相区分
- `FormLayout.php` (26) | Jalen 主题表单布局（column / row / tab / block）。 - 
- `FormWizard.php` (45) | Jalen Style 分步表单（JL-FORM-WIZARD）：对齐 Dcat mul
- `IconPicker.php` (31) | Jalen Style 图标选择器（JL-FIELD-ICON）：对齐 Dcat `$f
- `ImageUpload.php` (245) | Jalen Style 图片上传（JL-FIELD-UPLOAD）：对齐 Dcat Ad
- `JalenFilamentThemeServiceProvider.php` (124)
- `JalenForm.php` (422) | Jalen 表单布局构建器：column / row / tab / block。 - 
- `JalenStyleTheme.php` (410)
- `ListboxField.php` (42) | Jalen Style 左右穿梭多选（JL-FIELD-LISTBOX）：对齐 Dcat
- `MarkdownField.php` (54) | Jalen Style Markdown 编辑器（JL-FIELD-MARKDOWN）：
- `QuickCreate.php` (60) | Jalen Style 快捷创建（JL-TABLE-QUICK-CREATE）：对齐 D
- `QuickEdit.php` (68) | Jalen Style 快捷编辑（JL-TABLE-QUICK-EDIT）：对齐 Dca
- `RmbColors.php` (317) | 第五套人民币纸币主色库（1～100 元）。 主色调依据中国人民银行公开说明：1 橄榄绿 
- `RowExpand.php` (74) | Jalen Style 行展开/详情预览（JL-TABLE-EXPAND）：对齐 Dca
- `SelectResource.php` (58) | Jalen Style 弹窗选表（JL-FIELD-SELECT-RESOURCE）：对
- `SoftCompactColors.php` (169) | Soft+Compact 色板：暖纸灰 + 人民币主色（默认 20 元棕色）。 切换面额
- `SpecSelector.php` (102) | Jalen Style 规格筛选器（JL-FILTER-SELECTOR）：对齐 Dca
- `TableColumnFilter.php` (109) | Jalen Style 列筛选（JL-TABLE-COLUMN-FILTER）：对齐 D
- `TableCopyable.php` (34) | Jalen Style 一键复制列（JL-TABLE-COPYABLE）：对齐 Dcat
- `TableDisplay.php` (141) | Jalen Style 列展示（JL-TABLE-DISPLAY）：对齐 Dcat do
- `TableFiltersDisplay.php` (17) | Jalen 主题表格过滤器显示模式（对齐常见后台 panel / rightSide 语
- `TableFixColumns.php` (36) | Jalen Style 固定列（JL-TABLE-FIX-COLUMNS）：对齐 Dca
- `TableHeaderGroup.php` (31) | Jalen Style 组合表头（JL-TABLE-HEADER-GROUP）：对齐 D
- `TableInline.php` (105) | Jalen Style 行内编辑列（JL-TABLE-INLINE）：对齐 Dcat e
- `TableQuickSearch.php` (26) | Jalen Style 表格顶栏快捷搜索（JL-TABLE-QUICK-SEARCH）：
- `TableToolbar.php` (431) | Jalen Style 列表工具栏（JL-TABLE-TOOLBAR）：对齐 Dcat 
- `TagsField.php` (44) | Jalen Style 标签输入（JL-FIELD-TAGS）：对齐 Dcat `$fo

## Ai (13)

- `Ai/AiChatClient.php` (60) | 按厂商驱动分发：OpenAI 兼容 / Anthropic Messages。
- `Ai/AiContentService.php` (132)
- `Ai/Contracts/AiChatDriver.php` (14)
- `Ai/Drivers/AnthropicMessagesDriver.php` (103) | Anthropic 原生 Messages API（与 OpenAI /chat/com
- `Ai/Drivers/OpenAiCompatibleDriver.php` (53)
- `Ai/Exceptions/AiProviderException.php` (24) | 通用包 AI 提供商异常：携带稳定错误码与 HTTP 状态，继承 RuntimeExce
- `Ai/Models/AiSetting.php` (133) | AI 文案 BYOK 单例（foundation_ai_settings）。
- `Ai/OpenAiCompatibleClient.php` (38)
- `Ai/Prompts/ContentPrompts.php` (144)
- `Ai/Providers/AiProviderCatalog.php` (181) | 多厂商预设：后台选厂商后自动填 Base URL / 默认模型 / 协议驱动。
- `Ai/Support/AiEndpointGuard.php` (99) | Base URL 由后台管理员填写，服务端会带着 API Key 去请求： 生产默认只允
- `Ai/Support/AiTextActions.php` (370)
- `Ai/Support/ExternalHttpClient.php` (135) | 外部 HTTP 调用守门器：连接超时、总超时上限、轻量熔断与结构化耗时日志。

## Auth (1)

- `Auth/Pages/UsernameLogin.php` (217) | 后台 username 登录 + 首次密码失败后图形验证码（mews/captcha）。

## AvatarProviders (1)

- `AvatarProviders/InitialsAvatarProvider.php` (46) | 本地默认头像：SVG data URI，不依赖 ui-avatars 等外链。 CSP 

## Concerns (4)

- `Concerns/AppliesFormLayout.php` (172)
- `Concerns/RegistersAuthAndChromeHooks.php` (280)
- `Concerns/RegistersMetricsAssets.php` (79) | 注入 Jalen Metrics（ApexCharts + Alpine 工厂）脚本。 
- `Concerns/RegistersThemeStyles.php` (196)

## Forms (6)

- `Forms/Components/IconPicker.php` (83) | 可视化图标选择器：对齐 Dcat Admin `$form->icon()`（fonta
- `Forms/Components/JalenRichEditor.php` (61) | 富文本编辑器增强：回填 HTML 时把已存的本站 <video> 还原为 Filamen
- `Forms/Components/JalenSelect.php` (280) | 后台下拉：关系/动态搜索与超一页的静态选项可筛选；短枚举保持普通下拉。
- `Forms/Components/PasteHtmlEditor.php` (38) | 粘贴友好的 HTML 编辑器（非 TipTap）。 直接写入剪贴板 text/html，
- `Forms/Components/TreeCheckbox.php` (304) | 树形多选组件：卡片分组网格 + 三态父子联动 + 搜索/折叠/隐藏项开关。 适用于角色权
- `Forms/Components/TreeSelect.php` (14) | 父级菜单等树选：用本仓 Blade（teleport + fixed），避开 vendo

## Foundation (66)

- `Foundation/Commands/CheckPublicAssetsCommand.php` (33)
- `Foundation/Commands/DoctorCommand.php` (382) | 上线前自检：演示密钥 / 调试开关 / 默认后台路径 / 初始口令 / 运行环境。 pr
- `Foundation/Commands/ResetAdminPasswordCommand.php` (74) | 忘记口令 / 交付改密：php artisan jalen:admin:reset-pa
- `Foundation/Commands/SyncFilamentDocsCommand.php` (141) | 同步 Filament 5.x 离线文档到 docs/filament/5.x。 优先拉
- `Foundation/Concerns/ConfiguresAdminForm.php` (22)
- `Foundation/Concerns/ConfiguresAdminTreeToolbar.php` (48) | 树表工具栏：去掉 filament-tree 默认负 margin（图标会叠在一起），换
- `Foundation/Concerns/HasFullWidthForm.php` (14)
- `Foundation/Concerns/HasJalenCreateFormActions.php` (35) | 新建页底栏对齐菜单新建：取消 / 保存。
- `Foundation/Concerns/HasJalenEditFormActions.php` (39) | 编辑页底栏对齐菜单编辑：删除 / 取消 / 保存，页头不再放删除。
- `Foundation/Concerns/HasResourcePermissions.php` (159) | Filament 资源级 RBAC：按 {permissionPrefix}.view/
- `Foundation/Concerns/TranslatesAdminLabels.php` (53)
- `Foundation/Concerns/TranslatesAdminPageLabels.php` (27)
- `Foundation/FoundationConfig.php` (80) | 后台 Foundation 模块运行时配置（接入方在 Panel 注册前可改静态属性）。
- `Foundation/FoundationPlugin.php` (46) | Foundation 后台基础模块插件（RBAC、菜单、系统页）。
- `Foundation/FoundationRegistrar.php` (73)
- `Foundation/Livewire/CatalogActionsDemo.php` (141) | 组件库：真实 Filament Action / Notification / Moda
- `Foundation/Livewire/CatalogSchemaDemo.php` (203) | 组件库：用真实 Filament Schema 展示 Soft+Compact 下的表单
- `Foundation/Livewire/UploadFieldDemo.php` (86) | 组件库 JL-FIELD-UPLOAD / GALLERY 的可交互演示。 字段构造与正
- `Foundation/Models/AdminMenu.php` (112)
- `Foundation/Models/AdminPermission.php` (40)
- `Foundation/Models/AdminRole.php` (45)
- `Foundation/Models/AdminUser.php` (249) | 后台管理员（admin_users），Dcat 遗留 RBAC 表结构。
- `Foundation/Models/AiUsageLog.php` (46) | 后台 AI 调用元数据（不含提示词 / 正文）。
- `Foundation/Models/SiteSetting.php` (120) | 通用站点设置单例（foundation_site_settings 表）。 表名由 Fo
- `Foundation/Pages/AiSettings.php` (288)
- `Foundation/Pages/ComponentLibrary.php` (140)
- `Foundation/Pages/Dashboard.php` (189) | Foundation 系统概览：环境、存储、队列与健康检查。首页「仪表盘」由 App\F
- `Foundation/Pages/FilamentDocs.php` (171)
- `Foundation/Pages/OpsStatus.php` (186) | 只读运维状态：运行环境、队列积压 / 失败任务、计划任务清单。权限 ops.view。
- `Foundation/Pages/SecurityOverview.php` (258) | 只读安全概览：限流、白名单、验证码与审计日志尾部。权限沿用 settings.manag
- `Foundation/Pages/SiteSettings.php` (222)
- `Foundation/Resources/AdminMenus/AdminMenuResource.php` (207)
- `Foundation/Resources/AdminMenus/Pages/CreateAdminMenu.php` (43)
- `Foundation/Resources/AdminMenus/Pages/EditAdminMenu.php` (59) | 菜单编辑：底栏动作全部走 Jalen FormActions / Buttons 契约。
- `Foundation/Resources/AdminMenus/Pages/ListAdminMenus.php` (54)
- `Foundation/Resources/AdminPermissions/AdminPermissionResource.php` (236)
- `Foundation/Resources/AdminPermissions/Pages/CreateAdminPermission.php` (17)
- `Foundation/Resources/AdminPermissions/Pages/EditAdminPermission.php` (17)
- `Foundation/Resources/AdminPermissions/Pages/ListAdminPermissions.php` (67)
- `Foundation/Resources/AdminRoles/AdminRoleResource.php` (313)
- `Foundation/Resources/AdminRoles/Pages/CreateAdminRole.php` (66)
- `Foundation/Resources/AdminRoles/Pages/EditAdminRole.php` (122)
- `Foundation/Resources/AdminRoles/Pages/ListAdminRoles.php` (12)
- `Foundation/Resources/AdminUsers/AdminUserResource.php` (260)
- `Foundation/Resources/AdminUsers/Pages/CreateAdminUser.php` (33)
- `Foundation/Resources/AdminUsers/Pages/EditAdminUser.php` (33)
- `Foundation/Resources/AdminUsers/Pages/ListAdminUsers.php` (12)
- `Foundation/Resources/Users/Pages/CreateUser.php` (17)
- `Foundation/Resources/Users/Pages/EditUser.php` (17)
- `Foundation/Resources/Users/Pages/ListUsers.php` (12)
- `Foundation/Resources/Users/UserResource.php` (126)
- `Foundation/Rules/StrongPassword.php` (47)
- `Foundation/Support/AdminCredentials.php` (28) | Foundation 开箱初始管理员凭据的唯一真源。 迁移新建 admin 账号、文档说
- `Foundation/Support/AdminLocale.php` (131)
- `Foundation/Support/AdminMenuNavigation.php` (610) | [BIG] 
- `Foundation/Support/AdminMenus.php` (178) | Foundation 侧栏菜单基线（会员 / RBAC / 系统）。 首页「仪表盘」由 
- `Foundation/Support/AdminPermissions.php` (512) | Foundation 权限点：包内基线（RBAC + 系统页）+ 接入方业务模块。 业务
- `Foundation/Support/ClusterSubMenuAccess.php` (110) | Cluster 顶部子导航菜单映射与运行时授权判定（单一真源）。 供角色菜单树（Admi
- `Foundation/Support/FilamentDocsCatalog.php` (307) | Filament 5.x 离线文档目录真源：docs/filament/5.x。 索引来
- `Foundation/Support/ProductionGuard.php` (35) | 仓库刻意跟踪演示 .env：APP_ENV=production 时若仍是演示 APP_
- `Foundation/Support/RbacAssignmentService.php` (108) | Foundation RBAC 关联表读写入口（单一真源），避免宿主应用直接 DB::t
- `Foundation/Support/ResourceActionAuthorization.php` (69) | 自定义 Action（如表格里的「切换可见」「审批」）默认不鉴权； 挂在使用 HasRe
- `Foundation/Support/ResourceAuditTrail.php` (70) | 后台管理员在 Web 请求里对任意 Eloquent 模型的增删改写一条审计日志（sec
- `Foundation/Support/SecurityAuditTail.php` (79) | 读取 security 日志文件尾部，供安全概览页展示。不接受外部路径。
- `Foundation/Support/ServerSnapshot.php` (257) | 系统概览用的只读服务器快照（无密钥、无完整敏感路径）。
- `Foundation/Support/SystemHealth.php` (194) | 系统概览用的只读健康摘要（不含密钥）。完整检查留给运维状态 / 安全概览。

## Http (10)

- `Http/Controllers/SwitchAdminLocaleController.php` (24)
- `Http/JalenMiddleware.php` (30) | bootstrap/app.php 一行接入包内全局中间件： ->withMiddlew
- `Http/Middleware/BlockSuspiciousRequests.php` (120) | 拦截明显的扫描器请求（返回 404）。 路径按「整段」匹配而非子串，避免 /files/
- `Http/Middleware/ClarifyLivewireUploadErrors.php` (111) | Livewire 临时上传：把 PHP UPLOAD_ERR_* / post_max_
- `Http/Middleware/GuardAdminAccess.php` (95)
- `Http/Middleware/NormalizeFilamentAssetPaths.php` (71) | Filament Font 在 Windows 上用 DIRECTORY_SEPARAT
- `Http/Middleware/RequireInitialPasswordChange.php` (89) | 强制改掉开箱初始口令。仅当 security.force_initial_passwor
- `Http/Middleware/SecurityHeaders.php` (80)
- `Http/Middleware/SetAdminLocale.php` (22) | 按 session / 管理员 locale 字段应用后台界面语言（默认 zh_CN）。
- `Http/Middleware/ThrottleCaptchaRequests.php` (37) | mews/captcha 的 /captcha/* 路由自带 web 组、无限流；每张图

## Metrics (15)

- `Metrics/Bar.php` (92) | 柱状图卡片。组件编号：JL-CARD-BAR。
- `Metrics/Card.php` (57) | 基础统计卡片（无图表）。组件编号：JL-CARD-BASIC。
- `Metrics/Donut.php` (66) | 圆环图卡片。组件编号：JL-CARD-DONUT。
- `Metrics/Examples/GoalCompletion.php` (33) | RadialBar 示例。
- `Metrics/Examples/NewDevices.php` (53) | Donut 卡片示例。
- `Metrics/Examples/NewUsers.php` (46) | Line 卡片示例。
- `Metrics/Examples/ProductOrders.php` (68) | Round 多环示例。
- `Metrics/Examples/Sessions.php` (48) | Bar 卡片示例。
- `Metrics/Examples/TicketSupport.php` (27) | SingleRound 示例。
- `Metrics/Examples/TotalUsers.php` (34) | 基础卡片示例。
- `Metrics/Line.php` (98) | 线性趋势图卡片。组件编号：JL-CARD-LINE。
- `Metrics/MetricCard.php` (288) | Jalen 数据统计卡片基类（对齐 Dcat\Admin\Widgets\Metrics
- `Metrics/RadialBar.php` (77) | 径向条形卡片。组件编号：JL-CARD-RADIAL。
- `Metrics/Round.php` (69) | 多环形图卡片。组件编号：JL-CARD-ROUND。
- `Metrics/SingleRound.php` (71) | 单圆环卡片。组件编号：JL-CARD-SINGLE-ROUND。

## RichContent (1)

- `RichContent/VideoBlock.php` (118) | 富文本「插入视频」自定义块：本站磁盘落盘，前台使用原生 video（JS 增强为预览弹窗

## Security (5)

- `Security/AuditLogger.php` (75) | 安全审计日志（登录、限流、敏感操作）。 默认写入 logging 通道 `securit
- `Security/ConfigureRateLimiting.php` (52)
- `Security/InitialPasswordGate.php` (63) | 判断当前管理员是否仍在使用开箱初始口令。 结果写入会话，避免每个请求都做 bcrypt。
- `Security/LogAuthenticationEvents.php` (56) | 将 Laravel 认证事件写入 AuditLogger（仅 admin guard 默
- `Security/LoginCaptchaGate.php` (69) | 后台登录「失败后出验证码」的服务端标记：按 IP 与用户名分别记在缓存里。 只放 ses

## Support (10)

- `Support/AdminUpload.php` (164) | 后台上传：体积上限 + 图片自动压缩（大图 webp，≤200KB 原样）。 FileU
- `Support/EnsuresPublicAssets.php` (177) | 把包内 CSS/JS 同步到 public/，开箱即用，不依赖手工 vendor:pub
- `Support/FilamentValidation.php` (38) | Filament / Livewire 表单校验失败的统一抛法。 表单态挂在 data.
- `Support/HtmlSanitizer.php` (328) | 富文本白名单净化（防存储型 XSS）。 使用场景：后台富文本编辑器（FAQ conten
- `Support/Image/FileLogic.php` (279) | 后台图片落盘：≤200KB 保留原格式（无损剥离 EXIF 等元数据）；更大或带旋转方向
- `Support/Image/ImageLogic.php` (219) | 图像处理：EXIF 纠正、缩边、webp 编码（照片有损；图形有损/无损取更小）。
- `Support/Image/JpegExifOrientation.php` (162) | 从 JPEG 二进制读取 EXIF Orientation，不依赖 php-exif 扩
- `Support/Image/MetadataStripper.php` (162) | 小图原样落盘前无损剥离元数据（EXIF / XMP / IPTC / 文本块），防 GP
- `Support/RichEditorVideos.php` (537) | 富文本视频：入库展开为本站 <video>，回填编辑器时还原为 Filament 自定义
- `Support/Security.php` (130) | 安全相关工具：客户端 IP 解析、标识脱敏、日志上下文组装。

## Tables (1)

- `Tables/JalenTable.php` (70) | 列表操作列统一收成三点下拉，避免各 Resource 平铺编辑/删除链接。

## VisualEdit (3)

- `VisualEdit/Contracts/VisualEditStore.php` (18) | 前台可视化编辑的增量写入契约。 patches 键为点路径（如 hero_title、t
- `VisualEdit/Http/SavesVisualEditPatches.php` (119) | 可挂到路由的可视化编辑保存入口。 子类实现 permission() 与 store()
- `VisualEdit/VisualEdit.php` (48) | 前台可视化编辑门禁与资源路径助手。

