<?php

namespace Jalen\FilamentTheme;

use Alareqi\FilamentTree\Columns\TreeColumn;
use Filament\Actions\Action;
use Filament\Contracts\Plugin;
use Filament\Enums\DatabaseNotificationsPosition;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\UserMenuPosition;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Platform;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\Column;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Jalen\FilamentTheme\AvatarProviders\InitialsAvatarProvider;
use Jalen\FilamentTheme\Forms\Components\JalenSelect;
use Jalen\FilamentTheme\Http\Middleware\NormalizeFilamentAssetPaths;
use Jalen\FilamentTheme\Http\Middleware\RequireInitialPasswordChange;
use Jalen\FilamentTheme\Http\Middleware\SetAdminLocale;
use Jalen\FilamentTheme\RichContent\VideoBlock;
use Jalen\FilamentTheme\Support\RichEditorVideos;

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
    use Concerns\AppliesFormLayout;
    use Concerns\RegistersAuthAndChromeHooks;
    use Concerns\RegistersMetricsAssets;
    use Concerns\RegistersThemeStyles;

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
            : (TableFiltersDisplay::tryFrom((string) $mode) ?? TableFiltersDisplay::RightSide);

        return $this;
    }

    public function getFiltersDisplay(): TableFiltersDisplay
    {
        return $this->filtersDisplay;
    }

    /**
     * 主题级表单默认布局：block | column | row | tab。
     */
    public function formLayout(FormLayout|string $layout): static
    {
        $this->formLayout = $layout instanceof FormLayout
            ? $layout
            : (FormLayout::tryFrom((string) $layout) ?? FormLayout::Block);

        return $this;
    }

    public function getFormLayout(): FormLayout
    {
        return $this->formLayout;
    }

    /**
     * 启用 Foundation：自动注册 AdminUser/Role/Permission/Menu/Logs/Settings Resource 与页面、
     * 库驱动侧栏与默认 Dashboard。需先执行 migrate 与 JalenFoundationSeeder。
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
     * 使用接近 Filament 官方 demo 的原生外观（Blue 主色、不加载 Jalen/Dcat 自定义主题 CSS 与登录壳）。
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
     * 启用 Soft+Compact 主题：暖灰画布、高圆角卡片、柔和阴影、桌面紧凑控件。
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
     * 切换 Dcat 主题色：indigo | blue | blue-light | green（默认 indigo）。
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

            if (RichEditorVideos::enabled()) {
                $editor
                    ->customBlocks([
                        VideoBlock::class,
                    ])
                    ->minimalCustomBlockControls();
            }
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
}
