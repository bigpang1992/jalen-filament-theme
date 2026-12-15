@php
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
    {{-- ===== 统计卡片 ===== --}}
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

    {{-- ===== 表单布局 ===== --}}
    @case('form-block')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.form-block')
        @break
    @case('form-column')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.form-column')
        @break
    @case('form-row')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.form-row')
        @break
    @case('form-tab')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.form-tab')
        @break
    @case('form-wizard')
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.form-wizard')
        @break

    {{-- ===== 表单控件 / 筛选 / 按钮 / 其余示意 ===== --}}
    @case('field-input')
    @case('field-textarea')
    @case('field-select')
    @case('field-toggle')
    @case('field-checkbox')
    @case('field-upload')
    @case('field-upload-gallery')
    @case('field-select-resource')
    @case('field-markdown')
    @case('field-icon')
    @case('field-tags')
    @case('field-listbox')
    @case('filter-right')
    @case('filter-panel')
    @case('filter-selector')
    @case('btn-primary')
    @case('btn-secondary')
    @case('btn-warning')
    @case('btn-danger')
    @case('btn-success')
    @case('btn-outline')
    @case('btn-icon')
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
    @case('notice-toast')
    @case('overlay-modal')
    @case('overlay-slideover')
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
        @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.'.$demo)
        @break

    @default
        <p class="jalen-catalog-summary">暂无预览</p>
@endswitch
