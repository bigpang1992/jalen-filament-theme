

<?php
    $title = __('front.templates.title');
    $description = __('front.meta.templates_description');
?>

<?php $__env->startPush('head'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/front-templates.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="jf-tpl-hero">
    <div class="jf-container">
        <h1 class="jf-tpl-hero__title"><?php echo e(__('front.templates.hero_title')); ?></h1>
        <p class="jf-tpl-hero__lead"><?php echo e(__('front.templates.hero_lead', ['count' => count($templates)])); ?></p>
        <ol class="jf-tpl-steps" aria-label="<?php echo e(__('front.templates.steps_label')); ?>">
            <li><?php echo e(__('front.templates.step_1')); ?></li>
            <li><?php echo e(__('front.templates.step_2')); ?></li>
            <li><?php echo __('front.templates.step_3', [
                'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.templates.step_3_link')).'</a>',
            ]); ?></li>
        </ol>
    </div>
</section>

<div class="jf-container jf-tpl-groups">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $industry => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <section class="jf-tpl-group" aria-labelledby="jf-ind-<?php echo e($loop->index); ?>">
            <div class="jf-tpl-group__head">
                <h2 class="jf-tpl-group__title" id="jf-ind-<?php echo e($loop->index); ?>"><?php echo e($industry); ?></h2>
                <span class="jf-tpl-group__count"><?php echo e(__('front.templates.style_count', ['count' => count($items)])); ?></span>
            </div>
            <div class="jf-tpl-grid">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php
                        $p = $item['preview'] ?? [];
                        $headline = $p['headline'] ?? $item['title'];
                        $thumbBlocks = array_slice(is_array($p['blocks'] ?? null) ? $p['blocks'] : [], 0, 3);
                    ?>
                    <a class="jf-tpl-card" href="<?php echo e(route('front.templates.show', $item['slug'])); ?>">
                        <div
                            class="jf-tpl-card__thumb jf-tpl-card__thumb--<?php echo e($item['accent']); ?> jf-tpl-card__thumb--<?php echo e($item['layout']); ?>"
                            aria-hidden="true"
                        >
                            <div class="jf-tpl-card__thumb-chrome">
                                <span></span><span></span><span></span>
                            </div>
                            <div class="jf-tpl-card__thumb-body">
                                <div class="jf-tpl-card__thumb-nav">
                                    <em></em>
                                    <i></i><i></i><i></i>
                                </div>
                                <div class="jf-tpl-card__thumb-hero">
                                    <strong><?php echo e(\Illuminate\Support\Str::limit($headline, 22)); ?></strong>
                                    <span><?php echo e(\Illuminate\Support\Str::limit($p['lead'] ?? $item['summary'], 36)); ?></span>
                                </div>
                                <div class="jf-tpl-card__thumb-blocks">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $thumbBlocks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $block): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <div>
                                            <b></b>
                                            <em><?php echo e(\Illuminate\Support\Str::limit($block['title'] ?? '', 8)); ?></em>
                                        </div>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="jf-tpl-card__body">
                            <div class="jf-tpl-card__badges">
                                <span class="jf-tpl-card__badge jf-tpl-card__badge--<?php echo e($item['accent']); ?>"><?php echo e($item['style']); ?></span>
                            </div>
                            <h3 class="jf-tpl-card__title"><?php echo e($item['title']); ?></h3>
                            <p class="jf-tpl-card__text"><?php echo e($item['summary']); ?></p>
                            <ul class="jf-tpl-card__tags">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $item['tags']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <li><?php echo e($tag); ?></li>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            </ul>
                            <span class="jf-tpl-card__go"><?php echo e(__('front.templates.open_preview')); ?></span>
                        </div>
                    </a>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        </section>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/templates/index.blade.php ENDPATH**/ ?>