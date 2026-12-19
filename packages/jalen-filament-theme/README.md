# jalen/filament-theme

可复用的 **Filament 5** 后台主题。可选 Foundation：仪表盘、RBAC、站点设置、组件库、离线文档页，以及一份会员骨架 Resource。

本目录是库真源。仓库根是带前台的 Laravel 应用，通过 Composer path 引用本包。接到已有项目时，下面是最小步骤；清单细节见 [docs/developer.md](../../docs/developer.md) 的「作为库接入」与「Filament 离线文档」。不会编程的使用者请看仓库根 [README.md](../../README.md)。

## 依赖

| 项 | 要求 |
|----|------|
| PHP | `^8.3`（扩展 `gd` 供验证码，`fileinfo` 建议开启） |
| 宿主 | Laravel 12，且已有 Filament Panel（本仓库在此组合上验证） |
| `filament/filament` | `^5.0` |
| `intervention/image` | `^3.11`（`AdminUpload` 压缩） |
| `mews/captcha` | `^3.5`（登录图形验证码） |
| `alareqi/filament-tree` | `^1.0`（菜单 / 权限树） |

`composer require jalen/filament-theme` 会安装上表中的 Composer 依赖。

## 最小接入

```bash
composer require jalen/filament-theme
php artisan vendor:publish --tag=jalen-assets --force
php artisan filament:assets
php artisan storage:link
```

只要主题时，在 Panel 上注册插件，不要调用 `withFoundation()`：

```php
use Jalen\FilamentTheme\JalenStyleTheme;

$panel->plugin(
    JalenStyleTheme::make()
        ->brandTagline('管理后台')
        ->dcatTheme('indigo'),
);
```

注册后，`image-lightbox` 由主题注入 `PanelsRenderHook::BODY_END`，布局里不用再引。图片字段：

```php
use Filament\Forms\Components\FileUpload;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

AdminUpload::applyImageLimits(
    ImageUpload::style(
        FileUpload::make('avatar')->disk('public')->directory('avatars')->nullable(),
        ImageUpload::VARIANT_SQUARE
    ),
    2048
);
```

`public` disk 依赖上一步的 `storage:link`。静态资源标签是 `jalen-assets`；启动时 `EnsuresPublicAssets::sync()` 会再尝试同步，部署仍建议显式 publish。

## 启用 Foundation

```bash
php artisan vendor:publish --tag=jalen-foundation-config
php artisan migrate
```

已有 `config/jalen-foundation.php` 等文件时不要加 `--force`，否则会被包内默认值覆盖。

在 `panel()` 内、`->plugin()` 之前：

```php
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\JalenStyleTheme;

FoundationConfig::$guard = 'admin';

$panel
    ->authGuard('admin')
    ->path((string) config('jalen-foundation.admin_path', 'j7p3w8'))
    ->plugin(
        JalenStyleTheme::make()
            ->brandTagline('管理后台')
            ->withFoundation(),
    );
```

`config/auth.php` 需要 `admin` guard，provider 模型为 `Jalen\FilamentTheme\Foundation\Models\AdminUser`。

宿主 `bootstrap/app.php` 的 `withMiddleware` 需自行注册（包不改这个文件），一行即可：

```php
use Jalen\FilamentTheme\Http\JalenMiddleware;

->withMiddleware(function (Middleware $middleware): void {
    JalenMiddleware::register($middleware);
})
```

它会：按 `TRUSTED_PROXIES` 设置可信代理；全局追加 `SecurityHeaders`、`GuardAdminAccess`（`ADMIN_ALLOWED_IPS` 为空则放行）；`web` 组前置 `ThrottleCaptchaRequests`、`BlockSuspiciousRequests`、`ClarifyLivewireUploadErrors`。需要细调时照着 `JalenMiddleware::register()` 手工挂。

Panel 继续用 Filament 默认中间件栈。主题会自行追加 `NormalizeFilamentAssetPaths`。

会员 `UserResource` 是**骨架 / 可演示**：昵称、邮箱、密码。默认模型 `App\Models\User`，可用 `jalen-foundation.front_user_model` 替换；类不存在则不注册。不含电商或会员业务字段。

只发布安全 / 验证码配置时用标签 `jalen-security-config`。

## 配置项速查

| 键 | env | 说明 |
|----|-----|------|
| `jalen-foundation.admin_path` | `ADMIN_PATH` | 后台路径，默认 `j7p3w8` |
| `jalen-foundation.front_user_model` | `JALEN_FRONT_USER_MODEL` | 会员 Resource 模型；留空回退 `auth.providers.users.model`，都没有则不注册会员页 |
| `jalen-foundation.permission_modules` | — | 宿主业务模块权限点，见下节 |
| `jalen-foundation.demo_app_keys` | — | 视为「演示值」的 APP_KEY；production 下命中即拒绝启动 |
| `jalen-foundation.auto_sync_assets` | `JALEN_AUTO_SYNC_ASSETS` | 启动时同步静态资源；留空 = 非 production 开 |
| `jalen-foundation.mfa.enabled` / `.required` | `ADMIN_MFA_ENABLED` / `ADMIN_MFA_REQUIRED` | TOTP 两步验证（Filament 原生 `AppAuthentication` + 恢复码） |
| `security.limits.captcha_per_minute` | `SECURITY_LIMIT_CAPTCHA_PER_MINUTE` | 验证码图片每 IP 每分钟 |
| `security.limits.login_captcha_ttl` | `SECURITY_LOGIN_CAPTCHA_TTL` | 登录失败后「需要验证码」标记保留秒数（IP 与用户名各一份） |
| `security.block.script_user_agents` | `SECURITY_BLOCK_SCRIPT_UA` | 额外拦脚本 UA（curl、python-requests…），默认关 |
| `security.block.extra_paths` | — | 额外拦截的路径片段 |
| `security.audit_model_changes` | `SECURITY_AUDIT_MODEL_CHANGES` | 后台增删改审计（只记字段名） |
| `jalen-ai.require_https` / `allow_private_hosts` | `JALEN_AI_REQUIRE_HTTPS` / `JALEN_AI_ALLOW_PRIVATE_HOSTS` | AI Base URL 防 SSRF；留空时 production 严格 |

包的 `mergeConfigFrom` 只合并顶层键：宿主已发布的配置缺少新键时，嵌套数组（如 `security.block`）不会自动补齐，升级后请对照包内 `config/` 补上。

## 权限点

包内基线 slug（迁移时 `AdminPermissions::sync()` 写库，`administrator` 角色拥有 `*`）：

| 分组 | slug |
|------|------|
| 会员 | `users.view/create/update/delete` |
| 系统 | `settings.manage`、`components.view`、`filament_docs.view`、`ai.manage`、`ai.use`、`ops.view` |
| 权限管理 | `admins.*`、`roles.*`、`permissions.*`、`menus.*`（各含 view/create/update/delete） |

业务模块放在宿主，两种方式任选：

```php
// config/jalen-foundation.php
'permission_modules' => [
    'shop' => ['label' => 'admin.group.shop', 'order' => 200],              // 默认 CRUD 四个动作
    'report' => ['label' => '报表', 'order' => 210, 'actions' => ['view']],
],

// 或在 ServiceProvider::register()
AdminPermissions::registerModule('shop', 'admin.group.shop', 200);
```

改完跑一次 `php artisan migrate`（或在自己的迁移里调 `AdminPermissions::sync()`）。Resource 里：

```php
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

class OrderResource extends Resource
{
    use HasResourcePermissions;

    protected static string $permissionPrefix = 'shop';
}
```

页面、内置动作（Edit/Delete/批量删除）按 `shop.view/create/update/delete` 判定；**没写 `->authorize()` 的自定义 `Action` / `BulkAction` 默认要求 `update` 权限**（`ResourceActionAuthorization`），需要更细时在 Action 上显式 `->authorize(...)` 覆盖。权限名展示走 `foundation.permission_groups.*` / `permission_actions.*` 语言包，`label` 写翻译键即可跟随后台语言。

## 两步验证（TOTP）

默认开启「可选绑定」：管理员在「个人资料」里扫码绑定，生成恢复码。`ADMIN_MFA_REQUIRED=true` 时未绑定的账号登录后会被要求先绑定。丢失设备：`php artisan jalen:admin:reset-password {username} --disable-mfa`。

## 图表资源（ApexCharts）

`jalen-metrics.js` 全局加载（很小）；ApexCharts 只在声明的页面同步注入，其它页面按需懒加载：

```php
JalenStyleTheme::make()->metricsPages([ReportDashboard::class]); // 默认已含组件库页
```

## 前台可视化编辑（VisualEdit）接入示例

```php
use Jalen\FilamentTheme\VisualEdit\Contracts\VisualEditStore;
use Jalen\FilamentTheme\VisualEdit\Http\SavesVisualEditPatches;

final class SaveHomeCopy extends SavesVisualEditPatches
{
    protected function permission(): string
    {
        return 'settings.manage';
    }

    protected function store(): VisualEditStore
    {
        return app(HomeCopyStore::class); // 实现 applyPatches(array $patches): int
    }

    // 前台用 {!! !!} 直出的字段必须列出（支持 * 通配），保存前统一过 HtmlSanitizer
    protected function htmlPaths(): array
    {
        return ['intro_html', 'faq.*.answer'];
    }
}

// routes/web.php（需 admin 会话）
Route::post('/visual-edit/home', SaveHomeCopy::class)->middleware(['web', 'auth:admin']);
```

Blade 里用 `VisualEdit::enabled('settings.manage')` 判断是否输出编辑器资源（`VisualEdit::cssUrl()` / `jsUrl()`），可编辑节点加 `data-ve-edit="点路径"`（可选 `data-ve-label`），HTML 字段再加 `data-ve-html="1"`。未在 `htmlPaths()` 声明、但内容含 `<` 的字段也会被净化，异常只记日志，接口统一返回通用错误。

## 命令

| 命令 | 作用 |
|------|------|
| `jalen:doctor [--strict]` | 上线前自检：APP_KEY、APP_DEBUG、ADMIN_PATH、初始口令、验证码、storage:link、gd、可写目录、静态资源；production 或 `--strict` 下安全项 FAIL 时退出码 1 |
| `jalen:admin:reset-password {username?} [--password=] [--disable-mfa]` | 重置管理员口令，不带 `--password` 时生成随机强口令 |
| `jalen:assets:check` | 包内资源与 `public/` sha256 比对 |
| `filament:docs:sync` | 同步 Filament 离线文档 |

## 升级

1. `composer update jalen/filament-theme`
2. `php artisan migrate`（包内迁移含权限 / 菜单增量同步，幂等）
3. `php artisan vendor:publish --tag=jalen-assets --force && php artisan filament:assets`
4. 对照包内 `config/*.php` 给已发布的配置补新增键（见「配置项速查」）
5. `php artisan optimize:clear`，再 `php artisan jalen:doctor`

变更记录见仓库根 `CHANGELOG.md`。

## 包边界

本包只放通用能力：主题、Foundation（RBAC / 系统页 / 审计 / MFA）、上传压缩、安全中间件、AI 文案底座、VisualEdit 底座。项目品牌、Panel 路径、前台页面、业务 Resource 与其权限模块留在宿主应用。目前以 Composer path 包随 Starter 发布；未来独立成仓时，`packages/jalen-filament-theme/` 整目录即仓库根，无需改命名空间。

## 离线文档

`docs/filament/5.x`（相对宿主项目根）默认是桩。全文：

```bash
php artisan filament:docs:sync
```

后台页路径为 `/{ADMIN_PATH}/filament-docs`（`FilamentDocs`）。前台 `/docs` 属于 Starter 应用的说明页（`routes/web.php`）。
