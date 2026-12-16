<?php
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
?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php switch($demo):
    
    case ('basic'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(TotalUsers::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('line'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(NewUsers::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-1', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('donut'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(NewDevices::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-2', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('bar'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(Sessions::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-3', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('round'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(ProductOrders::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-4', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('radial'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(GoalCompletion::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-5', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('single-round'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(TicketSupport::class, []);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-6', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>

    
    <?php case ('form-block'): ?>
    <?php case ('form-column'): ?>
    <?php case ('form-row'): ?>
    <?php case ('form-tab'): ?>
    <?php case ('form-wizard'): ?>
    <?php case ('field-input'): ?>
    <?php case ('field-textarea'): ?>
    <?php case ('field-select'): ?>
    <?php case ('field-toggle'): ?>
    <?php case ('field-checkbox'): ?>
    <?php case ('field-tags'): ?>
    <?php case ('field-icon'): ?>
    <?php case ('field-listbox'): ?>
    <?php case ('field-markdown'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(CatalogSchemaDemo::class, ['demo' => $demo]);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-7', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>

    <?php case ('field-upload'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(UploadFieldDemo::class, ['variant' => UploadFieldDemo::VARIANT_COVER]);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-8', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
    <?php case ('field-upload-gallery'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(UploadFieldDemo::class, ['variant' => UploadFieldDemo::VARIANT_GALLERY]);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-9', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>

    
    <?php case ('btn-primary'): ?>
    <?php case ('btn-secondary'): ?>
    <?php case ('btn-warning'): ?>
    <?php case ('btn-danger'): ?>
    <?php case ('btn-success'): ?>
    <?php case ('btn-outline'): ?>
    <?php case ('btn-icon'): ?>
    <?php case ('notice-toast'): ?>
    <?php case ('overlay-modal'): ?>
    <?php case ('overlay-slideover'): ?>
        <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split(CatalogActionsDemo::class, ['demo' => $demo]);

$__keyOuter = $__key ?? null;

$__key = 'demo-'.$demoKey;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-326754583-10', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>

    
    <?php case ('field-select-resource'): ?>
    <?php case ('filter-right'): ?>
    <?php case ('filter-panel'): ?>
    <?php case ('filter-selector'): ?>
    <?php case ('badge-status'): ?>
    <?php case ('table-shell'): ?>
    <?php case ('table-toolbar'): ?>
    <?php case ('table-empty'): ?>
    <?php case ('table-pagination'): ?>
    <?php case ('table-tree'): ?>
    <?php case ('table-inline'): ?>
    <?php case ('table-display-dot'): ?>
    <?php case ('table-display-bool'): ?>
    <?php case ('table-display-label'): ?>
    <?php case ('table-display-progress'): ?>
    <?php case ('table-quick-create'): ?>
    <?php case ('table-quick-edit'): ?>
    <?php case ('table-expand'): ?>
    <?php case ('table-export'): ?>
    <?php case ('table-export-excel'): ?>
    <?php case ('table-copyable'): ?>
    <?php case ('table-quick-search'): ?>
    <?php case ('table-column-filter'): ?>
    <?php case ('table-switch-group'): ?>
    <?php case ('table-fix-columns'): ?>
    <?php case ('table-header-group'): ?>
    <?php case ('stack-note-codegen'): ?>
    <?php case ('stack-note-pjax'): ?>
    <?php case ('stack-note-multi-app'): ?>
    <?php case ('nav-sidebar'): ?>
    <?php case ('nav-topbar'): ?>
    <?php case ('auth-brand'): ?>
    <?php case ('auth-login'): ?>
    <?php case ('dash-kpi'): ?>
    <?php case ('dash-hero'): ?>
    <?php case ('dash-list'): ?>
    <?php case ('dash-meter'): ?>
    <?php case ('dash-quick'): ?>
    <?php case ('dash-empty'): ?>
        <?php echo $__env->make('jalen-filament-theme::foundation.pages.partials.catalog-demos.'.$demo, array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>

    <?php default: ?>
        <p class="jalen-catalog-summary">暂无预览</p>
<?php endswitch; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/foundation/pages/partials/component-library-demo.blade.php ENDPATH**/ ?>