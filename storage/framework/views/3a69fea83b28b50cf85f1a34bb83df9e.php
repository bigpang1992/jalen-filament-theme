

<?php
    $title = __('front.docs.title');
    $description = __('front.meta.docs_description');
?>

<?php $__env->startSection('content'); ?>
<section class="jf-page-hero" aria-labelledby="jf-docs-title">
    <div class="jf-container">
        <h1 class="jf-page-hero__title" id="jf-docs-title"><?php echo e(__('front.docs.h1')); ?></h1>
        <p class="jf-page-hero__lead"><?php echo e(__('front.docs.intro')); ?></p>
    </div>
</section>

<section class="jf-page jf-page--after-hero">
    <div class="jf-container">
        <div class="jf-prose jf-prose--panel">
            <h2><?php echo e(__('front.docs.s1_title')); ?></h2>
            <pre class="jf-code">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
            <p><?php echo e(__('front.docs.s1_note')); ?></p>

            <h2><?php echo e(__('front.docs.s2_title')); ?></h2>
            <ul class="jf-prose__links">
                <li>
                    <span><?php echo e(__('front.docs.link_home')); ?></span>
                    <a href="<?php echo e(route('front.home')); ?>">/<?php echo e(app()->getLocale()); ?></a>
                </li>
                <li>
                    <span><?php echo e(__('front.docs.link_templates')); ?></span>
                    <a href="<?php echo e(route('front.templates.index')); ?>">/<?php echo e(app()->getLocale()); ?>/templates</a>
                    <em><?php echo e(__('front.docs.link_templates_note')); ?></em>
                </li>
                <li>
                    <span><?php echo e(__('front.docs.link_ai')); ?></span>
                    <a href="<?php echo e(route('front.ai')); ?>">/<?php echo e(app()->getLocale()); ?>/ai</a>
                    <em><?php echo e(__('front.docs.link_ai_note')); ?></em>
                </li>
                <li>
                    <span><?php echo e(__('front.docs.link_about')); ?></span>
                    <a href="<?php echo e(route('front.about')); ?>">/<?php echo e(app()->getLocale()); ?>/about</a>
                </li>
                <li>
                    <span><?php echo e(__('front.docs.link_admin')); ?></span>
                    <a href="<?php echo e(url('/'.$adminPath)); ?>">/<?php echo e($adminPath); ?></a>
                    <em><?php echo e(__('front.docs.link_admin_note')); ?></em>
                </li>
            </ul>

            <h2><?php echo e(__('front.docs.s3_title')); ?></h2>
            <ol class="jf-prose__steps">
                <li><?php echo e(__('front.docs.s3_1')); ?></li>
                <li><?php echo e(__('front.docs.s3_2')); ?></li>
                <li><?php echo e(__('front.docs.s3_3')); ?></li>
            </ol>

            <h2><?php echo e(__('front.docs.s4_title')); ?></h2>
            <p><?php echo __('front.docs.s4_p', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.docs.cta_ai')).'</a>',
            ]); ?></p>

            <div class="jf-prose__actions">
                <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.docs.cta_ai')); ?></a>
                <a class="jf-btn jf-btn--ghost" href="<?php echo e(url('/'.$adminPath.'/login')); ?>"><?php echo e(__('front.docs.cta_admin')); ?></a>
            </div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/docs.blade.php ENDPATH**/ ?>