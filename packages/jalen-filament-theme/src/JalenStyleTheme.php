<?php

namespace Jalen\FilamentTheme;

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
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\Column;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\Foundation\Pages\Dashboard as FoundationDashboard;
use Jalen\FilamentTheme\Http\Middleware\NormalizeFilamentAssetPaths;
use Jalen\FilamentTheme\Http\Middleware\RequireInitialPasswordChange;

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

        $panel->colors(DcatColors::filamentColors($this->dcatTheme));

        // Filament Panel 不走 web 组；挂到面板栈以纠正 Windows 下 inter\index.css
        $panel->middleware([
            NormalizeFilamentAssetPaths::class,
        ]);

        // 生产且口令仍为开箱初始值时，只放行资料页与登出。插件 register 早于 Panel::authMiddleware，此处为追加。
        $panel->authMiddleware([
            RequireInitialPasswordChange::class,
        ]);

        $this->registerThemeStylesRenderHook($panel);
        $this->registerLayoutStylesRenderHook($panel);
        $this->registerLoginStylesRenderHook($panel);
        $this->registerDashboardStylesRenderHook($panel);
        $this->registerMetricsScriptRenderHook($panel);
        $this->registerLoginScreensaverRenderHook($panel);
        $this->registerAuthBrandRenderHook($panel);
        $this->registerTokenStyleRenderHook($panel);
        $this->registerImageLightboxRenderHook($panel);
    }

    /**
     * 主题主样式：放 public/css，经 HEAD_END 注入（避免 Filament app 包资源 404）。
     */
    protected function registerThemeStylesRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('css/filament/jalen-style.css');
                if (! is_file($absolute)) {
                    return '';
                }

                $href = asset('css/filament/jalen-style.css').'?v='.filemtime($absolute);

                return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="sheet">';
            }
        );
    }

    /**
     * 后台主布局边距 + PasteHtml 编辑器样式。
     */
    protected function registerLayoutStylesRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('css/filament/admin-layout-jalen.css');
                if (! is_file($absolute)) {
                    return '';
                }

                $href = asset('css/filament/admin-layout-jalen.css').'?v='.filemtime($absolute);

                return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="layout">';
            }
        );
    }

    /**
     * 登录页专用样式（勿挂到已登录后台页）。
     */
    protected function registerLoginStylesRenderHook(Panel $panel): void
    {
        $loginScope = $panel->getLoginRouteAction();
        if (! is_string($loginScope)) {
            $loginScope = FilamentLogin::class;
        }

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('css/filament/admin-login-jalen.css');
                if (! is_file($absolute)) {
                    return '';
                }

                $href = asset('css/filament/admin-login-jalen.css').'?v='.filemtime($absolute);

                return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="login">';
            },
            scopes: $loginScope,
        );
    }

    /**
     * 仪表盘专用样式（KPI 卡片 / 问候条）。
     */
    protected function registerDashboardStylesRenderHook(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            function () use ($panel): string {
                if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                    return '';
                }

                $absolute = public_path('css/filament/admin-dashboard-jalen.css');
                if (! is_file($absolute)) {
                    return '';
                }

                $href = asset('css/filament/admin-dashboard-jalen.css').'?v='.filemtime($absolute);

                return '<link rel="stylesheet" href="'.e($href).'" data-jalen-style="dashboard">';
            },
            scopes: FoundationDashboard::class,
        );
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

        // 列值默认居中；单列可再 ->alignStart() / ->alignEnd() 覆盖
        Column::configureUsing(function (Column $column) use ($panel): void {
            if (Filament::getCurrentPanel()?->getId() !== $panel->getId()) {
                return;
            }

            $column->alignCenter();
        });
    }

    /**
     * 登录页动态背景：Windows 屏保式撞边反弹；脚本内自检 .admin-login-jalen。
     */
    protected function registerLoginScreensaverRenderHook(Panel $panel): void
    {
        $loginScope = $panel->getLoginRouteAction();
        if (! is_string($loginScope)) {
            $loginScope = FilamentLogin::class;
        }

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
        $loginScope = $panel->getLoginRouteAction();
        if (! is_string($loginScope)) {
            $loginScope = FilamentLogin::class;
        }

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

                return view('jalen-filament-theme::components.image-lightbox')->render();
            }
        );
    }
}
