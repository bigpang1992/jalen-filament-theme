@php
    use Jalen\FilamentTheme\Foundation\Livewire\CatalogActionsDemo;
    use Jalen\FilamentTheme\Foundation\Livewire\CatalogSchemaDemo;
    use Jalen\FilamentTheme\Foundation\Livewire\UploadFieldDemo;
    use Jalen\FilamentTheme\Metrics\Examples\GoalCompletion;
    use Jalen\FilamentTheme\Metrics\Examples\NewDevices;
    use Jalen\FilamentTheme\Metrics\Examples\NewUsers;
    use Jalen\FilamentTheme\Metrics\Examples\ProductOrders;
    use Jalen\FilamentTheme\Metrics\Examples\Sessions;
    use Jalen\FilamentTheme\Metrics\Examples\TicketSupport;
    use Jalen\FilamentTheme\Metrics\Examples\TotalUsers;

    $demoKey = (string) ($item['id'] ?? $demo);
@endphp

@switch($demo)
    {{-- ===== 统计卡片（真实 Metrics Livewire） ===== --}}
    @case('basic')
        @livewire(TotalUsers::class, [], key('demo-'.$demoKey))
        @break
    @case('line')
        @livewire(NewUsers::class, [], key('demo-'.$demoKey))
        @break
    @case('donut')
        @livewire(NewDevices::class, [], key('demo-'.$demoKey))
        @break
    @case('bar')
        @livewire(Sessions::class, [], key('demo-'.$demoKey))
        @break
    @case('round')
        @livewire(ProductOrders::class, [], key('demo-'.$demoKey))
        @break
    @case('radial')
        @livewire(GoalCompletion::class, [], key('demo-'.$demoKey))
        @break
    @case('single-round')
        @livewire(TicketSupport::class, [], key('demo-'.$demoKey))
        @break

    {{-- ===== 表单分区 / 控件（真实 Filament Schema） ===== --}}
    @case('form-block')
    @case('form-column')
    @case('form-row')
    @case('form-tab')
    @case('form-wizard')
    @case('field-input')
    @case('field-textarea')
    @case('field-select')
    @case('field-toggle')
    @case('field-checkbox')
    @case('field-tags')
    @case('field-icon')
    @case('field-listbox')
    @case('field-markdown')
        @livewire(CatalogSchemaDemo::class, ['demo' => $demo], key('demo-'.$demoKey))
        @break

    @case('field-upload')
        @livewire(UploadFieldDemo::class, ['variant' => UploadFieldDemo::VARIANT_COVER], key('demo-'.$demoKey))
        @break
    @case('field-upload-gallery')
        @livewire(UploadFieldDemo::class, ['variant' => UploadFieldDemo::VARIANT_GALLERY], key('demo-'.$demoKey))
        @break

    {{-- ===== 按钮 / 通知 / 弹层（真实 Filament Action） ===== --}}
    @case('btn-primary')
    @case('btn-secondary')
    @case('btn-warning')
    @case('btn-danger')
    @case('btn-success')
    @case('btn-outline')
    @case('btn-icon')
    @case('notice-toast')
    @case('overlay-modal')
    @case('overlay-slideover')
        @livewire(CatalogActionsDemo::class, ['demo' => $demo], key('demo-'.$demoKey))
        @break

    {{-- ===== Soft 静态示意（筛选 / 表格 / 导航 / 认证 / 仪表盘） ===== --}}
    @case('field-select-resource')
    @case('filter-right')
    @case('filter-panel')
    @case('filter-selector')
    @case('badge-status')
    @case('table-shell')
    @case('table-toolbar')
    @case('table-empty')
    @case('table-pagination')
    @case('table-tree')
    @case('table-inline')
    @case('table-display-dot')
    @case('table-display-bool')
    @case('table-display-label')
    @case('table-display-progress')
    @case('table-quick-create')
    @case('table-quick-edit')
    @case('table-expand')
    @case('table-export')
    @case('table-export-excel')
    @case('table-copyable')
    @case('table-quick-search')
    @case('table-column-filter')
    @case('table-switch-group')
    @case('table-fix-columns')
    @case('table-header-group')
    @case('stack-note-codegen')
    @case('stack-note-pjax')
    @case('stack-note-multi-app')
    @case('nav-sidebar')
    @case('nav-topbar')
    @case('auth-brand')
    @case('auth-login')
    @case('dash-kpi')
    @case('dash-hero')
    @case('dash-list')
    @case('dash-meter')
    @case('dash-quick')
    @case('dash-empty')
    @case('color-rmb-overview')
    @case('color-rmb-1')
    @case('color-rmb-5')
    @case('color-rmb-10')
    @case('color-rmb-20')
    @case('color-rmb-50')
    @case('color-rmb-100')
    @case('badge-chip')
    @case('badge-counter')
    @case('badge-dot')
    @case('notice-banner')
    @case('notice-empty')
    @case('notice-skeleton')
    @case('overlay-confirm')
    @case('overlay-dropdown')
    @case('nav-breadcrumb')
    @case('nav-stepper')
    @case('nav-segmented')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.'.$demo)
        @break

    @default
        <p class="jalen-catalog-summary">暂无预览</p>
@endswitch
