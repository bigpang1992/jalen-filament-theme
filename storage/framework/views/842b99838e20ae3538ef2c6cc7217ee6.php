

<?php
    $title = __('front.about.title');
    $description = __('front.meta.about_description');
?>

<?php $__env->startSection('content'); ?>
<section class="jf-page-hero" aria-labelledby="jf-about-title">
    <div class="jf-container">
        <h1 class="jf-page-hero__title" id="jf-about-title"><?php echo e(__('front.about.h1')); ?></h1>
        <p class="jf-page-hero__lead"><?php echo __('front.about.p1', ['name' => '<strong>'.e($siteName).'</strong>']); ?></p>
    </div>
</section>

<section class="jf-page jf-page--after-hero">
    <div class="jf-container">
        <div class="jf-prose jf-prose--panel">
            <p><?php echo e(__('front.about.p2')); ?></p>
            <h2><?php echo e(__('front.about.stack_title')); ?></h2>
            <ul class="jf-prose__chips">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = __('front.about.stack'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <li><?php echo e($item); ?></li>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </ul>
            <div class="jf-prose__actions">
                <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.about.cta_ai')); ?></a>
                <a class="jf-btn jf-btn--ghost" href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.about.cta_docs')); ?></a>
            </div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/about.blade.php ENDPATH**/ ?>