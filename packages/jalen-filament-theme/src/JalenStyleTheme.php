<?php

namespace Jalen\FilamentTheme;

use Alareqi\FilamentTree\Columns\TreeColumn;
use Filament\Actions\Action;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Tables\Filters\SelectFilter;
use Jalen\FilamentTheme\Forms\Components\JalenSelect;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Platform;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Route;
use Jalen\FilamentTheme\AvatarProviders\InitialsAvatarProvider;
use Jalen\FilamentTheme\Foundation\Pages\ComponentLibrary;
use Jalen\FilamentTheme\Foundation\Pages\Dashboard as FoundationDashboard;
use Jalen\FilamentTheme\Foundation\Pages\FilamentDocs;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;
use Jalen\FilamentTheme\Http\Controllers\SwitchAdminLocaleController;
use Jalen\FilamentTheme\Http\Middleware\NormalizeFilamentAssetPaths;
use Jalen\FilamentTheme\Http\Middleware\RequireInitialPasswordChange;
use Jalen\FilamentTheme\Http\Middleware\SetAdminLocale;

/**
 * Jalen Style：可复用 Filament 主题插件。
 *
 * 负责色板、主题 CSS、登录页品牌块、列表过滤器、表单布局、Metrics；不负责业务 Resource。
 * 色板对齐 Dcat Admin 2.x（默认 indigo #5c6bc6；可切 blue / blue-light / green）。
 *
 * 静态资源由 ServiceProvider 启动时自动同步到 public/css|js/filament；亦可手动 vendor:publish --tag=jalen-assets。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/theme-and-color/8085
 */
class JalenStyleTheme implements Plugin
{
    use Concerns\RegistersMetricsAssets;

    protected ?string $brandName = null;

    protected ?string $brandTagline = null;

    /** Dcat 主题色：indigo | blue | blue-light | green */
    protected string $dcatTheme = DcatColors::DEFAULT_THEME;

    /** 列表过滤器默认显示：rightSide（右侧滑出）；可改为 panel（下拉面板）。 */
    protected TableFiltersDisplay $filtersDisplay = TableFiltersDisplay::RightSide;

    /** 表单默认布局：block（分块）；可改为 column / row / tab。 */
    protected FormLayout $formLayout = FormLayout::Block;

    /** 是否同时注册 Foundation（RBAC / 系统页 / 库驱动侧栏）。 */
    protected bool $foundationEnabled = false;

    /**
     * 接近官方 Filament demo 的默认外观：不注入 Dcat/Jalen 重皮肤、登录插画/屏保、仪表盘皮肤。
     * 仍保留 Foundation、上传预览、资产路径中间件等能力。
     */
    protected bool $nativeAppearance = false;

    /**
     * Soft+Compact 自有主题：暖底圆润 + 桌面紧凑密度（观感仿制，非付费包）。
     * 与 nativeAppearance / Dcat 重皮肤互斥；启用后关闭 jalen-style 与 Geeker 登录壳。
     */
    protected bool $softCompactAppearance = false;

    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'jalen-style';
    }

    public function brandName(?string $name): static
    {
        $this->brandName = $name;

        return $this;
    }

    public function brandTagline(?string $tagline): static
    {
        $this->brandTagline = $tagline;

        return $this;
    }

    /**
     * 主题级列表过滤器显示模式：panel | rightSide。
     */
    public function filtersDisplay(TableFiltersDisplay|string $mode): static
    {
        $this->filtersDisplay = $mode instanceof TableFiltersDisplay
            ? $mode
            : (TableFiltersDisplay::tryFrom($mode) ?? TableFiltersDisplay::RightSide);

        return $this;
    }

    public function getFiltersDisplay(): TableFiltersDisplay
    {
        return $this->filtersDisplay;
    }

    /**
     * 主题级表单布局：column | row | tab | block。
     */
    public function formLayout(FormLayout|string $layout): static
    {
        $this->formLayout = $layout instanceof FormLayout
            ? $layout
            : (FormLayout::tryFrom($layout) ?? FormLayout::Block);

        return $this;
    }

    public function getFormLayout(): FormLayout
    {
        return $this->formLayout;
    }

    /**
     * 启用 Foundation 后台基础模块（也可单独使用 FoundationPlugin）。
     */
    public function withFoundation(bool $enabled = true): static
    {
        $this->foundationEnabled = $enabled;

        return $this;
    }

    public function hasFoundation(): bool
    {
        return $this->foundationEnabled;
    }

    /**
     * 官方 demo 风：关掉 jalen-style / 登录皮肤 / Dcat token，主色改 Filament Blue。
     * Foundation 仪表盘仍注入局部 admin-dashboard-jalen.css（作用域仅该页，非整套重皮肤）。
     * RBAC（withFoundation）与 image-lightbox 不受影响。
     */
    public function nativeAppearance(bool $enabled = true): static
    {
        $this->nativeAppearance = $enabled;

        if ($enabled) {
            $this->softCompactAppearance = false;
        }

        return $this;
    }

    public function hasNativeAppearance(): bool
    {
        return $this->nativeAppearance;
    }

    /**
     * Soft+Compact 自有外观：暖灰/森绿、大圆角轻阴影、桌面紧凑间距；登录页贴近 Soft 气质。
     * 回退官方默认：改调 nativeAppearance()。回退 Dcat 重皮肤：两者都不要调。
     */
    public function softCompactAppearance(bool $enabled = true): static
    {
        $this->softCompactAppearance = $enabled;

        if ($enabled) {
            $this->nativeAppearance = false;
        }

        return $this;
    }

    public function hasSoftCompactAppearance(): bool
    {
        return $this->softCompactAppearance;
    }

    /**
     * Dcat Admin 主题色（对照 admin.layout.color）。
     */
    public function dcatTheme(string $theme): static
    {
        $this->dcatTheme = DcatColors::normalizeTheme($theme);

        return $this;
    }

    public function getDcatTheme(): string
    {
        return $this->dcatTheme;
    }

    public function getBrandName(): ?string
    {
        return $this->brandName;
    }

    public function getBrandTagline(): ?string
    {
        return $this->brandTagline;
    }

    /**
     * 把 panel / rightSide 应用到具体 Table（Resource 也可单独调用覆盖默认）。
     */
    public static function applyFiltersDisplay(Table $table, TableFiltersDisplay $mode): Table
    {
        return match ($mode) {
            TableFiltersDisplay::Panel => $table
                ->filtersLayout(FiltersLayout::Dropdown)
                ->filtersFormWidth(Width::ExtraSmall)
                ->filtersTriggerAction(fn (Action $action): Action => $action
                    ->slideOver(false)),
            TableFiltersDisplay::RightSide => $table
                ->filtersLayout(FiltersLayout::Modal)
                ->filtersFormWidth(Width::Medium)
                ->filtersTriggerAction(fn (Action $action): Action => $action
                    ->slideOver()
                    ->modalWidth(Width::Medium)),
        };
    }

    /**
     * 把 column / row / tab / block 应用到 Schema（扁平 components 或已由 JalenForm 组装好的结构）。
     *
     * @param  array<int, mixed>  $components
     */
    public static function applyFormLayout(Schema $schema, FormLayout|string $layout, array $components): Schema
    {
        $mode = $layout instanceof FormLayout
            ? $layout
            : (FormLayout::tryFrom((string) $layout) ?? FormLayout::Block);

        $class = 'jalen-form jalen-form--'.$mode->value;

        return match ($mode) {
            FormLayout::Row => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components($components),

            FormLayout::Column => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsColumns($components)),

            FormLayout::Tab => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsTabs($components)),

            FormLayout::Block => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components(self::wrapAsBlocks($components)),

            FormLayout::Wizard => $schema
                ->columns(1)
                ->extraAttributes(['class' => $class])
                ->components($components),
        };
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsColumns(array $components): array
    {
        if (self::alreadyHasGrid($components)) {
            return $components;
        }

        $count = max(1, count($components));
        $span = max(1, intdiv(12, $count));

        return [
            Grid::make(12)
                ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--column'])
                ->schema(array_map(
                    function (mixed $component) use ($span): mixed {
                        if ($component instanceof Component) {
                            return $component->columnSpan($span);
                        }

                        return Group::make([$component])->columnSpan($span);
                    },
                    $components,
                )),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsTabs(array $components): array
    {
        if (count($components) === 1 && $components[0] instanceof Tabs) {
            return $components;
        }

        $tabs = [];
        foreach ($components as $index => $component) {
            if ($component instanceof Tab) {
                $tabs[] = $component;

                continue;
            }

            if ($component instanceof Section) {
                $heading = $component->getHeading();
                $label = is_string($heading) && $heading !== ''
                    ? $heading
                    : '分区 '.($index + 1);
                $tabs[] = Tab::make($label)->schema([$component->compact()]);

                continue;
            }

            $tabs[] = Tab::make('分区 '.($index + 1))->schema(
                is_array($component) ? $component : [$component]
            );
        }

        return [
            Tabs::make('jalen_form_tabs')
                ->persistTabInQueryString('jalen_tab')
                ->contained(false)
                ->extraAttributes(['class' => 'jalen-form-tabs'])
                ->tabs($tabs),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<int, mixed>
     */
    private static function wrapAsBlocks(array $components): array
    {
        if (self::alreadyHasGrid($components) || self::allSections($components)) {
            return $components;
        }

        return [
            Section::make()
                ->compact()
                ->schema($components)
                ->extraAttributes(['class' => 'jalen-form-block']),
        ];
    }

    /**
     * @param  array<int, mixed>  $components
     */
    private static function alreadyHasGrid(array $components): bool
    {
        return count($components) === 1 && $components[0] instanceof Grid;
    }

    /**
     * @param  array<int, mixed>  $components
     */
    private static function allSections(array $components): bool
    {
        if ($components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! $component instanceof Section) {
                return false;
            }
        }

        return true;
    }

    /**
     * @deprecated 使用 DcatColors::filamentColors()；保留方法名避免外部引用断裂。
     *
     * @return array<int, string>
     */
    public static function teal(): array
    {
        return Color::hex(DcatColors::theme(DcatColors::DEFAULT_THEME)['primary']);
    }

    public function register(Panel $panel): void
    {
        if ($this->foundationEnabled) {
            Foundation\FoundationRegistrar::registerOnPanel($panel);
        }

        // 本地 SVG 默认头像，避免外链 ui-avatars 与缺失文件裂图。
        $panel->defaultAvatarProvider(InitialsAvatarProvider::class);

        if ($this->softCompactAppearance) {
            // Panel 会把 family 包进单引号 CSS 变量；只传单一族名，回退栈写在 jalen-soft-compact.css
            // 布局对齐官方 demo：关闭顶栏 → 搜索/通知进侧栏上方，用户菜单进侧栏 footer（左下）
            $panel
                ->colors(SoftCompactColors::filamentColors())
                ->font('system-ui', provider: LocalFontProvider::class)
                ->serifFont('Georgia', provider: LocalFontProvider::class)
                ->topbar(false)
                ->maxContentWidth(Width::Full)
                ->globalSearch(true, GlobalSearchPosition::Sidebar)
                ->globalSearchKeyBindings(['ctrl+k', 'command+k'])
                ->globalSearchFieldSuffix(fn (): string => Platform::detect() === Platform::Mac ? '⌘K' : 'Ctrl K')
                // 顶栏已关闭，此处用 Topbar 停用 footer 默认实例；实际由 GLOBAL_SEARCH_END 挂载 Sidebar 触发器并与搜索框同行显示。
                ->databaseNotifications(
                    true,
                    position: DatabaseNotificationsPosition::Topbar,
                )
                ->userMenu(true, UserMenuPosition::Sidebar);
        } elseif ($this->nativeAppearance) {
            // 对齐 https://github.com/filamentphp/demo AdminPanelProvider：primary => Color::Blue
            $panel->colors([
                'primary' => Color::Blue,
            ]);
        } else {
            $panel->colors(DcatColors::filamentColors($this->dcatTheme));
        }

        // Filament Panel 不走 web 组；挂到面板栈以纠正 Windows 下 inter\index.css
        $panel->middleware([
            NormalizeFilamentAssetPaths::class,
            SetAdminLocale::class,
        ]);

        // 生产且口令仍为开箱初始值时，只放行资料页与登出。插件 register 早于 Panel::authMiddleware，此处为追加。
        $panel->authMiddleware([
            RequireInitialPasswordChange::class,
        ]);

        $this->registerLocaleSwitchRoutes($panel);
        $this->registerLocaleSwitcherRenderHooks($panel);
        $this->registerLocaleUserMenuItems($panel);

        if ($this->softCompactAppearance) {
            $this->registerSoftCompactStylesRenderHook($panel);
            $this->registerSoftCompactSidebarNotificationsRenderHook($panel);
            $this->registerSoftCompactLoginStylesRenderHook($panel);
            // Soft+Compact 不挂 Dcat tokens；桥接 --jalen-teal-* → 当前人民币 primary（默认 CNY_20）
            $this->registerSoftCompactTokenStyleRenderHook($panel);
            // Soft+Compact 登录也挂左栏品牌插画（样式由 admin-login-soft-compact.css 接管）
            $this->registerAuthBrandRenderHook($panel);
            $this->registerLoginAuroraRenderHook($panel);
            $this->registerLoginParticleRenderHook($panel);
        } elseif (! $this->nativeAppearance) {
            $this->registerThemeStylesRenderHook($panel);
            $this->registerLoginStylesRenderHook($panel);
            $this->registerLoginScreensaverRenderHook($panel);
            $this->registerAuthBrandRenderHook($panel);
            $this->registerLoginParticleRenderHook($panel);
            $this->registerTokenStyleRenderHook($panel);
        }

        // Foundation 自定义仪表盘视图依赖 dash-*；官方风 / SoftCompact 也保留（仅 scopes 到该页）
        $this->registerDashboardStylesRenderHook($panel);
        // 组件库 / 文档页 CSS 走 HEAD（勿写进 Page Blade 顶层 <link>，Livewire morph 会掏空内容）
        $this->registerCatalogStylesRenderHook($panel);
        $this->registerDocsStylesRenderHook($panel);

        // 布局边距 + PasteHtml 编辑器：功能向，官方风也保留
        $this->registerLayoutStylesRenderHook($panel);
        $this->registerMetricsScriptRenderHook($panel);
        // SoftCompact / native 不挂 jalen-style；上传卡 / 图标选择 / TreeSelect 与 lightbox 始终配套注入
        $this->registerImageUploadStylesRenderHook($panel);
        $this->registerFormPickersStylesRenderHook($panel);
        $this->registerImageLightboxRenderHook($panel);
        $this->registerModalChromeRenderHook($panel);
        $this->registerSelectPagerRenderHook($panel);
    }

    protected function registerLocaleSwitchRoutes(Panel $panel): void
    {
        $panel->routes(function (): void {
            Route::post('/locale/{locale}', SwitchAdminLocaleController::class)
                ->whereIn('locale', AdminLocale::switchableCodes())
                ->name('jalen.locale.switch');
        });
    }

    /**
     * 登录等 simple 页保留右上角紧凑切换（未登录无头像菜单）。
     * 已登录后台语言改走用户菜单，不再占侧栏 footer。
     */
    protected function registerLocaleSwitcherRenderHooks(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::SIMPLE_PAGE_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                return view('jalen-filament-theme::components.locale-switcher', [
                    'variant' => 'auth',
                ])->render();
            },
        );
    }

    protected function registerLocaleUserMenuItems(Panel $panel): void
    {
        $items = [];
        $sort = 50;

        foreach (array_keys(AdminLocale::SWITCHABLE) as $code) {
            $items['locale_'.$code] = Action::make('locale_'.$code)
                ->label(fn (): string => AdminLocale::nativeName($code))
                ->icon(fn (): Heroicon => AdminLocale::resolve() === $code
                    ? Heroicon::CheckCircle
                    : Heroicon::Language)
                ->url(fn (): string => AdminLocale::switchUrl($code))
                ->postToUrl()
                ->disabled(fn (): bool => AdminLocale::resolve() === $code)
                ->sort($sort++);
        }

        $panel->userMenuItems($items);
    }

    /**
     * Soft+Compact 主样式：public/css/filament/jalen-soft-compact.css。
     */
    protected function registerSoftCompactStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-soft-compact.css', 'data-jalen-style="soft-compact"');
    }

    /**
     * 通知入口与侧栏搜索框同行置于搜索栏右侧；显式使用 Sidebar 触发器以保留收起态与未读角标。
     */
    protected function registerSoftCompactSidebarNotificationsRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId() || ! Filament::auth()->check()) {
                    return '';
                }

                return view('jalen-filament-theme::components.sidebar-notifications')->render();
            },
        );
    }

    /**
     * Soft+Compact 登录页样式（勿挂到已登录后台页）。
     */
    protected function registerSoftCompactLoginStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-login-soft-compact.css', 'data-jalen-style="soft-compact-login"', $this->loginScope($panel));
    }

    /**
     * 主题主样式：放 public/css，经 HEAD_END 注入（避免 Filament app 包资源 404）。
     */
    protected function registerThemeStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-style.css', 'data-jalen-style="sheet"');
    }

    /**
     * 后台主布局边距 + PasteHtml 编辑器样式。
     */
    protected function registerLayoutStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-layout-jalen.css', 'data-jalen-style="layout"');
    }

    /**
     * 登录页专用样式（勿挂到已登录后台页）。
     */
    protected function registerLoginStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-login-jalen.css', 'data-jalen-style="login"', $this->loginScope($panel));
    }

    /**
     * 仪表盘专用样式（KPI 卡片 / 问候条）。
     */
    protected function registerDashboardStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/admin-dashboard-jalen.css', 'data-jalen-style="dashboard"', FoundationDashboard::class);
    }

    /**
     * 组件库目录页样式（仅 ComponentLibrary）。
     */
    protected function registerCatalogStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-catalog.css', 'data-jalen-catalog="sheet"', ComponentLibrary::class);
    }

    /**
     * 离线 Filament 文档页样式（仅 FilamentDocs）。
     */
    protected function registerDocsStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/filament-docs.css', 'data-filament-docs="sheet"', FilamentDocs::class);
    }

    /**
     * HEAD_END 注入 public 下的样式表（带 mtime 版本号）；仅本面板生效，$scopes 可限定到具体 Page。
     *
     * @param  string|array<class-string>|null  $scopes
     */
    protected function registerStylesheetHook(Panel $panel, string $relativePath, string $dataAttribute, string|array|null $scopes = null): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel, $relativePath, $dataAttribute): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel) && in_array($relativePath, [
                    'css/filament/admin-layout-jalen.css',
                    'css/filament/jalen-image-upload.css',
                    'css/filament/jalen-form-pickers.css',
                ], true)) {
                    return '';
                }

                return static::stylesheetTag($relativePath, $dataAttribute);
            },
            scopes: $scopes,
        );
    }

    /** 文件缺失时返回空串，避免 404 噪音。 */
    public static function stylesheetTag(string $relativePath, string $dataAttribute = ''): string
    {
        $absolute = public_path($relativePath);

        if (! is_file($absolute)) {
            return '';
        }

        $href = asset($relativePath).'?v='.filemtime($absolute);

        return '<link rel="stylesheet" href="'.e($href).'"'.($dataAttribute !== '' ? ' '.$dataAttribute : '').'>';
    }

    protected function loginScope(Panel $panel): string
    {
        $loginScope = $panel->getLoginRouteAction();

        return is_string($loginScope) ? $loginScope : FilamentLogin::class;
    }

    protected function isLoginRequest(Panel $panel): bool
    {
        return (string) (request()->route()?->getActionName() ?? '') === $this->loginScope($panel);
    }

    public function boot(Panel $panel): void
    {
        $mode = $this->filtersDisplay;

        // 面板内 Action 默认 Medium，与 Buttons::SIZE / 全局按钮壳一致
        Action::configureUsing(function (Action $action) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $action->defaultSize(Buttons::SIZE);
        });

        RichEditor::configureUsing(function (RichEditor $editor) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $editor->resizableImages();
        });

        FileUpload::configureUsing(function (FileUpload $upload) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            ImageUpload::applyBootPlaceholder($upload);
        });

        Table::configureUsing(function (Table $table) use ($panel, $mode): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            static::applyFiltersDisplay($table, $mode);
            // 列表操作列统一列头；单表可再覆盖 recordActionsColumnLabel()
            $table->recordActionsColumnLabel(__('jalen-filament-theme::theme.table_actions'));
            $table->recordActionsAlignment(Alignment::Center->value);
            // Dcat 默认刷新；Resource 若调用 toolbarActions() 会整组替换，需改用 TableToolbar::actions()
            $table->pushToolbarActions([
                TableToolbar::refreshAction(),
            ]);
        });

        // 列值默认居中；单列可再 ->alignStart() / ->alignEnd() 覆盖。树表由 CSS 排除强制居中。
        Column::configureUsing(function (Column $column) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $column->alignCenter();
        });

        TreeColumn::configureUsing(function (TreeColumn $column) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $column->alignStart();
        });

        // 筛选下拉改非原生并预加载；是否带搜索由 JalenSelect::isSearchable() 按选项数量决定。
        SelectFilter::configureUsing(function (SelectFilter $filter) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $filter->native(false)->preload()->optionsLimit(JalenSelect::PAGE_SIZE);
        });
    }

    /**
     * 登录页动态背景：Windows 屏保式撞边反弹；脚本内自检 .admin-login-jalen。
     */
    protected function registerLoginScreensaverRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('js/filament/admin-login-screensaver.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/admin-login-screensaver.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="login-screensaver"></script>';
            },
            scopes: $loginScope,
        );
    }

    /**
     * 仅登录页 simple layout：卡片上方渲染 Jalen 品牌块（勿挂到资料页等其它 simple 页）。
     */
    protected function registerAuthBrandRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIMPLE_LAYOUT_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $brandName = $this->getBrandName();

                if (blank($brandName)) {
                    $panelBrandName = $panel->getBrandName();
                    $brandName = $panelBrandName instanceof Htmlable
                        ? strip_tags($panelBrandName->toHtml())
                        : (string) $panelBrandName;
                }

                return view('jalen-filament-theme::themes.jalen.login-brand', [
                    'brandName' => $brandName,
                    'brandTagline' => $this->getBrandTagline(),
                    'brandLogo' => $panel->getBrandLogo(),
                    'brandLogoHeight' => $panel->getBrandLogoHeight(),
                ])->render();
            },
            scopes: $loginScope,
        );
    }

    /**
     * 登录页左侧粒子点阵（仅登录 scope；脚本自检 .jalen-login-particles）。
     */
    protected function registerLoginParticleRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('js/filament/admin-login-particles.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/admin-login-particles.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="login-particles"></script>';
            },
            scopes: $loginScope,
        );
    }

    /**
     * 登录页全屏极光氛围（挂 BODY_START，避免被 layout 的 backdrop-filter 裁成局部）。
     */
    protected function registerLoginAuroraRenderHook(Panel $panel): void
    {
        $loginScope = $this->loginScope($panel);

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_START,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                return view('jalen-filament-theme::themes.jalen.login-aurora')->render();
            },
            scopes: $loginScope,
        );
    }

    /**
     * 注入 Dcat 色板 CSS 变量，保证排在主题 stylesheet 之后。
     */
    protected function registerTokenStyleRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $css = DcatColors::cssCustomProperties($this->dcatTheme);

                return '<style data-jalen-style="tokens" data-dcat-theme="'.e($this->dcatTheme).'">'."\n".$css."\n</style>";
            }
        );
    }

    /**
     * Soft+Compact：注入 --jalen-teal-* 等桥接 token（值来自 RmbColors，默认 CNY_20）。
     */
    protected function registerSoftCompactTokenStyleRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $css = SoftCompactColors::cssCustomProperties();

                return '<style data-jalen-style="tokens" data-jalen-tokens="soft-compact">'."\n".$css."\n</style>";
            }
        );
    }

    /**
     * JL-FIELD-UPLOAD 卡片样式：SoftCompact / native 不加载 jalen-style，须单独注入。
     */
    protected function registerImageUploadStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-image-upload.css', 'data-jalen-style="image-upload"');
    }

    /**
     * JL-FIELD-ICON + TreeSelect：SoftCompact / native 不加载 jalen-style，须单独注入。
     */
    protected function registerFormPickersStylesRenderHook(Panel $panel): void
    {
        $this->registerStylesheetHook($panel, 'css/filament/jalen-form-pickers.css', 'data-jalen-style="form-pickers"');
    }

    /**
     * JL-FIELD-UPLOAD：注入缩略图卡 + 大图预览层（CSS 会隐藏 FilePond 原生预览）。
     */
    protected function registerImageLightboxRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                return view('jalen-filament-theme::components.image-lightbox')->render();
            }
        );
    }

    /**
     * 后台弹窗拖拽 / 放大缩小脚本（登录页不挂）。
     */
    protected function registerModalChromeRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                $absolute = public_path('js/filament/jalen-modal-chrome.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/jalen-modal-chrome.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="modal-chrome"'
                    .' data-label-fullscreen="'.e(__('jalen-filament-theme::theme.modal_fullscreen')).'"'
                    .' data-label-restore="'.e(__('jalen-filament-theme::theme.modal_restore')).'"'
                    .'></script>';
            }
        );
    }

    /**
     * 可搜索的表单与筛选下拉：选项分页。
     */
    protected function registerSelectPagerRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                if ($this->isLoginRequest($panel)) {
                    return '';
                }

                $absolute = public_path('js/filament/jalen-select-pager.js');
                if (! is_file($absolute)) {
                    return '';
                }

                $src = asset('js/filament/jalen-select-pager.js').'?v='.filemtime($absolute);

                return '<script src="'.e($src).'" defer data-jalen-style="select-pager"'
                    .' data-label-prev="'.e(__('jalen-filament-theme::theme.select_prev')).'"'
                    .' data-label-next="'.e(__('jalen-filament-theme::theme.select_next')).'"'
                    .' data-label-page="'.e(__('jalen-filament-theme::theme.select_page')).'"'
                    .'></script>';
            }
        );
    }
}
