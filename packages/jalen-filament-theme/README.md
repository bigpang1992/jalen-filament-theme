# jalen/filament-theme

可复用的 **Filament 5** 后台主题。可选 Foundation：仪表盘、RBAC、站点设置、组件库、离线文档页，以及一份会员骨架 Resource。

本目录是库真源。仓库根是带前台的 Laravel 应用，通过 Composer path 引用本包。接到已有项目时，下面是最小步骤；清单细节见仓库根 [README.md](../../README.md) 的「作为库接入」与「Filament 离线文档」。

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
php artisan vendor:publish --tag=jalen-foundation-config --force
php artisan migrate
```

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

宿主 `bootstrap/app.php` 的 `withMiddleware` 需自行挂上（包不改这个文件）：

- `Jalen\FilamentTheme\Http\Middleware\SecurityHeaders`（全局）
- `Jalen\FilamentTheme\Http\Middleware\GuardAdminAccess`（全局；`ADMIN_ALLOWED_IPS` 为空则放行）
- `Jalen\FilamentTheme\Http\Middleware\BlockSuspiciousRequests`（`web` 组）
- `Jalen\FilamentTheme\Http\Middleware\ClarifyLivewireUploadErrors`（`web` 组）

Panel 继续用 Filament 默认中间件栈。主题会自行追加 `NormalizeFilamentAssetPaths`。

会员 `UserResource` 是**骨架 / 可演示**：昵称、邮箱、密码。默认模型 `App\Models\User`，可用 `jalen-foundation.front_user_model` 替换；类不存在则不注册。不含电商或会员业务字段。

只发布安全 / 验证码配置时用标签 `jalen-security-config`。

## 离线文档

`docs/filament/5.x`（相对宿主项目根）默认是桩。全文：

```bash
php artisan filament:docs:sync
```

后台页路径为 `/{ADMIN_PATH}/filament-docs`（`FilamentDocs`）。前台 `/docs` 属于 Starter 应用的说明页（`routes/web.php`）。
