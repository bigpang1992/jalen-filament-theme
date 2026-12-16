<?php
    use Jalen\FilamentTheme\Foundation\Support\AdminLocale;

    $current = AdminLocale::resolve();
    $variant = $variant ?? 'auth';
?>

<nav
    class="jalen-locale-switcher jalen-locale-switcher--<?php echo e($variant); ?>"
    aria-label="<?php echo e(__('jalen-filament-theme::foundation.locale.aria')); ?>"
>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = AdminLocale::SWITCHABLE; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $short): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php
            $active = $current === $code;
            $url = AdminLocale::switchUrl($code);
        ?>
        <form method="POST" action="<?php echo e($url); ?>" class="jalen-locale-switcher__form">
            <?php echo csrf_field(); ?>
            <button
                type="submit"
                class="jalen-locale-switcher__btn<?php echo e($active ? ' is-active' : ''); ?>"
                <?php if($active): ?> aria-current="true" <?php endif; ?>
                title="<?php echo e(AdminLocale::nativeName($code)); ?>"
            >
                <?php echo e($short); ?>

            </button>
        </form>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</nav>
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/components/locale-switcher.blade.php ENDPATH**/ ?>