# Jalen Filament Theme

可复用的 Filament 5 后台主题与 **Foundation** 基础后台模块。从 TimeVip 后台抽取，供其它 Laravel / Filament 项目直接接入。

## 能力一览

### 主题（Jalen Style）

- 命名空间：`Jalen\FilamentTheme`
- 插件：`JalenStyleTheme`
- Dcat 色板、按钮契约、表单布局、表格增强、Metrics、组件库目录 `ComponentCatalog`

### Foundation（后台基础）

- 命名空间：`Jalen\FilamentTheme\Foundation\...`
- 视图 / 语言：`jalen-filament-theme::foundation.*`、`jalen-filament-theme::foundation.*` 语言键
- **仪表盘** `Dashboard`（占位 KPI，无业务 Metrics）
- **RBAC**：管理员、角色、权限点、菜单（Resources + 树表）
- **系统**：站点设置（通用名称/Logo/联系）、组件库、Filament 文档浏览器
- **导航**：`AdminMenuNavigation`（仅 Foundation URI 映射）
- **辅助**：`HasResourcePermissions`、`AdminPermissions`（精简基线）、数据库 migrations

## 安装

```bash
composer config repositories.jalen-filament-theme vcs https://github.com/bigpang1992/jalen-filament-theme.git
composer require jalen/filament-theme:dev-main
php artisan vendor:publish --tag=jalen-assets
php artisan vendor:publish --tag=jalen-foundation-config
php artisan migrate
```

本地 path 仓库见下方「开发」说明。

## 接入 Panel

### 仅主题

```php
use Jalen\FilamentTheme\FormLayout;
use Jalen\FilamentTheme\JalenStyleTheme;
use Jalen\FilamentTheme\TableFiltersDisplay;

$panel->plugin(
    JalenStyleTheme::make()
        ->brandName('Your App')
        ->filtersDisplay(TableFiltersDisplay::RightSide)
        ->formLayout(FormLayout::Block),
);
```

### 主题 + Foundation（推荐）

```php
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\FoundationPlugin;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\JalenStyleTheme;

FoundationConfig::$guard = 'admin'; // 与 Panel::authGuard() 一致

$panel
    ->authGuard('admin')
    ->login(\App\Filament\Pages\Auth\Login::class) // 需自行实现 username 登录
    ->plugin(
        JalenStyleTheme::make()
            ->brandName('Your App')
            ->withFoundation(), // 注册 RBAC / 系统页 / admin_menu 导航
    );
```

或单独挂载 Foundation（不配主题也可）：

```php
$panel->plugin(FoundationPlugin::make()->guard('admin'));
```

### 开箱默认账号

| 项 | 默认值 |
|----|--------|
| 用户名 | `admin`（`AdminCredentials::USERNAME`） |
| 密码 | `Jl@9kW!4nPx#7mQr`（`AdminCredentials::INITIAL_PASSWORD`） |

- 首次 `migrate` 时若不存在该用户会自动创建，并绑定 `administrator` 角色、同步权限与菜单基线。
- 可用环境变量覆盖：`JALEN_FOUNDATION_ADMIN_USERNAME` / `JALEN_FOUNDATION_ADMIN_PASSWORD`。
- **刻意与 TimeVip 等业务项目初始口令不同**；上线后请立即修改。

**注意**

1. `AdminUser` 模型：`Jalen\FilamentTheme\Foundation\Models\AdminUser`，配置 `auth.guards.admin` 与 `providers.users.model`。
2. Foundation Resource/Page 使用 `shouldRegisterNavigation = false`，侧栏由 `admin_menu` + `AdminMenuNavigation` 驱动。
3. Filament 文档页依赖宿主项目 `docs/filament/5.x`；未安装时显示提示页。
4. 组件库依赖已发布的 `jalen-catalog.css`。

## 目录

```
src/                      主题 PHP + Foundation/
src/Foundation/           Models、Resources、Pages、Support、Concerns
database/migrations/      RBAC + foundation_site_settings
resources/views/foundation/
resources/lang/*/foundation.php
config/jalen-foundation.php
```

## License

MIT