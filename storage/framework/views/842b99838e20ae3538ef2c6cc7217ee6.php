

<?php
    $title = __('front.about.title');
    $description = __('front.meta.about_description');
?>

<?php $__env->startSection('content'); ?>
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1><?php echo e(__('front.about.h1')); ?></h1>
        <p><?php echo __('front.about.p1', ['name' => '<strong>'.e($siteName).'</strong>']); ?></p>
        <p><?php echo e(__('front.about.p2')); ?></p>
        <h2><?php echo e(__('front.about.stack_title')); ?></h2>
        <ul>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = __('front.about.stack'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <li><?php echo e($item); ?></li>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </ul>
        <p>
            <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.about.cta_ai')); ?></a>
            <a class="jf-btn jf-btn--ghost" href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.about.cta_docs')); ?></a>
        </p>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/about.blade.php ENDPATH**/ ?>