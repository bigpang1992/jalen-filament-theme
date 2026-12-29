# 照抄范例（RECIPES）

做同类需求前只读下面列出的范例文件，不要重新发明写法。改完跑 `composer verify`（涉及前台/移动/模板加 `-- --test`）。

## 1. 新增前台页面（含移动端）

- 范例控制器：`app/Http/Controllers/Front/HomeController.php`（一律 `FrontView::page('front.x', $data)`，禁止直接 `view()`）
- 范例视图（PC）：`resources/views/front/about.blade.php`（继承 `front.layouts.app`，类名 `jf-`，禁 CDN）
- 范例视图（移动）：`resources/views/front/mobile/about.blade.php`（继承 `front.mobile.layouts.app`，用 `<x-m::*>`）
- 共享数据：`app/Support/FrontPage/ContentPages.php`（移动模板内禁止新增 DB 查询）
- 路由：`routes/web.php` 或 `routes/front/*.php`（挂在 `{locale}` 与无前缀两处，命名 `front.*`）
- 文案：`lang/zh_CN/front.php`（并同步其它 6 种语言；检查 `php scripts/check-arch.php --lang`）
- 验收：`composer verify -- --test`

## 2. 新增后台 Resource（受模块开关与权限控制）

- 范例 Resource：`app/Filament/Resources/Cms/` 或 `app/Filament/Resources/Shop/`（先读 `docs/ai/map-filament.md`）
- 权限点：根 `config/jalen-foundation.php` 的 `permission_modules` 登记；Resource `use HasResourcePermissions` + `$permissionPrefix`
- 表单超 80 行拆私有构建方法或 `Schema` 类；图片字段用 `ImageUpload::style()` + 外层 `AdminUpload::applyImageLimits()`
- 站点模块门禁：`GatesAppModule` / `HasDemoResourceLabels`
- 验收：`composer verify`

## 3. 新增后台设置页

- 范例：`app/Filament/Pages/FrontLocaleSettings.php`
- 关键点：`canAccess()` 校验 `settings.manage` 权限；导航标题走 `__('admin.nav.*')`；Page Blade 顶层禁止 `<link>`
- 验收：`composer verify`

## 4. 新增 Support 服务类

- 模板：`php artisan make:class Support/FooService`（已配定制 stub：`strict_types` + `final`）
- 规范：业务规则与事务下沉到这里，Controller 只调它；布尔 `is/has/can`、查询 `find/get/list`
- 单测：`php artisan make:test FooServiceTest`
- 验收：`composer verify`

## 5. 新增 starter 模板皮肤

- 范例：`app/Support/Templates/Starter/nonprofit.php`（单个行业一个小文件，无需动 `FrontTemplates.php` 逻辑）
- 注册：在 `app/Support/Templates/StarterTemplates.php` 列表加入文件名
- 预览与实时：`resources/views/front/templates/previews/shell.blade.php` + 移动端同名文件
- 验收：`composer verify -- --test`

## 6. 新增前台样式 / 修改包内静态资源

- 前台 CSS：放 `public/css/front-*.css`（本地，`jf-` 前缀，移动端 `jf-m-`）
- 包内 CSS/JS/图：改 `packages/jalen-filament-theme/resources/{css,js,images}` 后跑 skill `publish-jalen-assets`
- 验收：`composer verify`（会检查 200 与无 CDN）
