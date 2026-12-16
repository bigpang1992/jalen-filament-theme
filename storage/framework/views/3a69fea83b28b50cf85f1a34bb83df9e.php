

<?php
    $title = __('front.docs.title');
    $description = __('front.meta.docs_description');
?>

<?php $__env->startSection('content'); ?>
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1><?php echo e(__('front.docs.h1')); ?></h1>
        <p><?php echo e(__('front.docs.intro')); ?></p>

        <h2><?php echo e(__('front.docs.s1_title')); ?></h2>
        <pre class="jf-code">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
        <p><?php echo e(__('front.docs.s1_note')); ?></p>

        <h2><?php echo e(__('front.docs.s2_title')); ?></h2>
        <ul>
            <li><?php echo e(__('front.docs.link_home')); ?> — <a href="<?php echo e(route('front.home')); ?>">/<?php echo e(app()->getLocale()); ?></a></li>
            <li><?php echo e(__('front.docs.link_templates')); ?> — <a href="<?php echo e(route('front.templates.index')); ?>">/<?php echo e(app()->getLocale()); ?>/templates</a> <?php echo e(__('front.docs.link_templates_note')); ?></li>
            <li><?php echo e(__('front.docs.link_ai')); ?> — <a href="<?php echo e(route('front.ai')); ?>">/<?php echo e(app()->getLocale()); ?>/ai</a> <?php echo e(__('front.docs.link_ai_note')); ?></li>
            <li><?php echo e(__('front.docs.link_about')); ?> — <a href="<?php echo e(route('front.about')); ?>">/<?php echo e(app()->getLocale()); ?>/about</a></li>
            <li><?php echo e(__('front.docs.link_admin')); ?> — <a href="<?php echo e(url('/'.$adminPath)); ?>">/<?php echo e($adminPath); ?></a> <?php echo e(__('front.docs.link_admin_note')); ?></li>
        </ul>

        <h2><?php echo e(__('front.docs.s3_title')); ?></h2>
        <ol>
            <li><?php echo e(__('front.docs.s3_1')); ?></li>
            <li><?php echo e(__('front.docs.s3_2')); ?></li>
            <li><?php echo e(__('front.docs.s3_3')); ?></li>
        </ol>

        <h2><?php echo e(__('front.docs.s4_title')); ?></h2>
        <p><?php echo __('front.docs.s4_p', [
            'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.docs.cta_ai')).'</a>',
        ]); ?></p>

        <p>
            <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.docs.cta_ai')); ?></a>
            <a class="jf-btn jf-btn--ghost" href="<?php echo e(url('/'.$adminPath.'/login')); ?>"><?php echo e(__('front.docs.cta_admin')); ?></a>
        </p>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/docs.blade.php ENDPATH**/ ?>