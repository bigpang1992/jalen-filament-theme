<?php
    $paths = match ($icon) {
        'metrics' => ['M3 17l4-5 3 3 5-7 2 2', 'M3 19h14'],
        'forms' => ['M4 5h12v3H4z', 'M4 10h12v3H4z', 'M4 15h8v3H4z'],
        'fields' => ['M4 6h12', 'M4 10h12', 'M4 14h8', 'M4 17h5'],
        'filters' => ['M4 5h12l-4 5v5l-4 2V10L4 5z'],
        'actions' => ['M5 10h10', 'M12 6l4 4-4 4'],
        'badges' => ['M4 8a4 3 0 0 1 6 0 4 3 0 0 1 6 0v2a8 7 0 0 1-6 7 8 7 0 0 1-6-7V8z'],
        'table' => ['M3 5h14v12H3z', 'M3 9h14', 'M8 5v12', 'M13 5v12'],
        'feedback' => ['M4 5h12v8H8l-3 3v-3H4V5z'],
        'overlays' => ['M5 6h10v10H5z', 'M8 4h9v9'],
        'navigation' => ['M4 5h4v12H4z', 'M10 5h6', 'M10 9h6', 'M10 13h4'],
        'auth' => ['M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', 'M4 17a6 6 0 0 1 12 0'],
        'dashboard' => ['M3 11h6v7H3z', 'M11 4h6v14h-6z', 'M3 4h6v5H3z'],
        default => ['M4 4h12v12H4z'],
    };
?>
<svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $paths; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <path d="<?php echo e($d); ?>" />
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</svg>
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/foundation/pages/partials/catalog-demos/category-icon.blade.php ENDPATH**/ ?>