

<?php
    $title = $template['title'];
    $description = $template['summary'];
    $promptId = 'jf-prompt-'.$template['slug'];
?>

<?php $__env->startPush('head'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/front-templates.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
    <script
        src="<?php echo e(asset('js/front-copy.js')); ?>"
        defer
        data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
        data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
    ></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var panel = document.getElementById('jf-prompt-panel');
        if (!panel) return;
        function openPrompt() {
          panel.open = true;
        }
        if (window.location.hash === '#jf-prompt-panel') openPrompt();
        document.querySelectorAll('a[href="#jf-prompt-panel"]').forEach(function (a) {
          a.addEventListener('click', openPrompt);
        });
      });
    </script>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="jf-container jf-tpl-show">
    <div class="jf-tpl-bar">
        <div class="jf-tpl-bar__meta">
            <p class="jf-tpl-bar__eyebrow"><?php echo e($template['industry']); ?> · <?php echo e($template['style']); ?></p>
            <h1><?php echo e($template['title']); ?></h1>
            <p><?php echo e($template['summary']); ?></p>
        </div>
        <div class="jf-tpl-bar__actions">
            <a class="jf-btn jf-btn--line" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.templates.all')); ?></a>
            <a class="jf-btn jf-btn--line" href="#jf-prompt-panel"><?php echo e(__('front.templates.prompt')); ?></a>
            <button
                type="button"
                class="jf-btn jf-btn--solid"
                data-copy
                data-copy-target="#<?php echo e($promptId); ?>"
                data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
                data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
            ><?php echo e(__('front.templates.copy_prompt')); ?></button>
        </div>
    </div>

    <p class="jf-tpl-preview-label"><?php echo e(__('front.templates.preview_label')); ?></p>

    <div class="jf-tpl-browser" aria-label="<?php echo e(__('front.templates.browser_label')); ?>">
        <div class="jf-tpl-browser__chrome">
            <div class="jf-tpl-browser__dots" aria-hidden="true">
                <span></span><span></span><span></span>
            </div>
            <div class="jf-tpl-browser__url" title="<?php echo e(__('front.templates.preview_sample')); ?>">
                <?php echo e(($template['preview']['brand'] ?? 'demo')); ?>.example /
            </div>
            <button
                type="button"
                class="jf-tpl-browser__copy"
                data-copy
                data-copy-target="#<?php echo e($promptId); ?>"
                data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
                data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
                title="<?php echo e(__('front.templates.copy_prompt')); ?>"
            ><?php echo e(__('front.templates.copy_prompt')); ?></button>
        </div>
        <div class="jf-tpl-preview jf-tpl-preview--scroll">
            <?php echo $__env->make($template['preview_view'] ?? 'front.templates.previews.shell', [
                'template' => $template,
                'siteName' => $siteName,
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    <details class="jf-tpl-prompt" id="jf-prompt-panel">
        <summary class="jf-tpl-prompt__summary">
            <span>
                <strong id="jf-prompt-title"><?php echo e(__('front.templates.prompt_title')); ?></strong>
                <em><?php echo e(__('front.templates.prompt_sub')); ?></em>
            </span>
            <span class="jf-tpl-prompt__chev" aria-hidden="true"></span>
        </summary>
        <div class="jf-tpl-prompt__body">
            <div class="jf-tpl-prompt__head">
                <p class="jf-tpl-prompt__hint">
                    <?php echo __('front.templates.prompt_hint', [
                        'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.nav.ai')).'</a>',
                    ]); ?>

                </p>
                <button
                    type="button"
                    class="jf-btn jf-btn--solid"
                    data-copy
                    data-copy-target="#<?php echo e($promptId); ?>"
                    data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
                    data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
                ><?php echo e(__('front.templates.copy_once')); ?></button>
            </div>
            <label class="jf-skip" for="<?php echo e($promptId); ?>"><?php echo e(__('front.templates.prompt_full')); ?></label>
            <textarea id="<?php echo e($promptId); ?>" readonly rows="16"><?php echo e($prompt); ?></textarea>
        </div>
    </details>

    <p class="jf-tpl-show__foot">
        <?php echo __('front.templates.foot', [
            'count' => count($templates),
            'list' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.templates.list')).'</a>',
        ]); ?>

    </p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/templates/show.blade.php ENDPATH**/ ?>