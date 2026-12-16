

<?php
    $title = __('front.ai.title');
    $description = __('front.meta.ai_description');
?>

<?php $__env->startPush('scripts'); ?>
    <script
        src="<?php echo e(asset('js/front-copy.js')); ?>"
        defer
        data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
        data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
    ></script>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="jf-aiwf-hero" aria-labelledby="jf-aiwf-title">
    <div class="jf-container">
        <p class="jf-aiwf-hero__kicker"><?php echo e(__('front.ai.kicker')); ?></p>
        <h1 class="jf-aiwf-hero__title" id="jf-aiwf-title"><?php echo e(__('front.ai.h1')); ?></h1>
        <p class="jf-aiwf-hero__lead"><?php echo e(__('front.ai.lead')); ?></p>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.ai.cta_templates')); ?></a>
            <a class="jf-btn jf-btn--ghost" href="#jf-aiwf-examples"><?php echo e(__('front.ai.cta_examples')); ?></a>
        </div>
    </div>
</section>

<section class="jf-section jf-section--ink" aria-labelledby="jf-aiwf-steps-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-aiwf-steps-title"><?php echo e(__('front.ai.steps_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.ai.steps_lead')); ?></p>
        </div>

        <ol class="jf-aiwf-steps">
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">1</span>
                <div>
                    <h3 class="jf-aiwf-step__title"><?php echo e(__('front.ai.step_1_title')); ?></h3>
                    <p class="jf-aiwf-step__text">
                        <?php echo __('front.ai.step_1_text', [
                            'templates' => '<a href="'.e(route('front.templates.index')).'">'.e(__('front.ai.step_1_link')).'</a>',
                        ]); ?>

                    </p>
                </div>
            </li>
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">2</span>
                <div>
                    <h3 class="jf-aiwf-step__title"><?php echo e(__('front.ai.step_2_title')); ?></h3>
                    <p class="jf-aiwf-step__text"><?php echo e(__('front.ai.step_2_text')); ?></p>
                </div>
            </li>
            <li class="jf-aiwf-step">
                <span class="jf-aiwf-step__n" aria-hidden="true">3</span>
                <div>
                    <h3 class="jf-aiwf-step__title"><?php echo e(__('front.ai.step_3_title')); ?></h3>
                    <p class="jf-aiwf-step__text">
                        <?php echo __('front.ai.step_3_text', [
                            'home' => '<a href="'.e(route('front.home')).'">'.e(__('front.ai.step_3_home')).'</a>',
                            'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.ai.step_3_admin')).'</a>',
                        ]); ?>

                    </p>
                </div>
            </li>
        </ol>
    </div>
</section>

<section class="jf-section jf-section--muted" aria-labelledby="jf-aiwf-acc-title">
    <div class="jf-container">
        <div class="jf-section__head">
            <h2 class="jf-section__title" id="jf-aiwf-acc-title"><?php echo e(__('front.ai.acc_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.ai.acc_lead')); ?></p>
        </div>
        <div class="jf-aiwf-acc">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $accelerators; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <article class="jf-aiwf-acc__card">
                    <h3 class="jf-aiwf-acc__title"><?php echo e($item['title']); ?></h3>
                    <p class="jf-aiwf-acc__text"><?php echo e($item['blurb']); ?></p>
                </article>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </div>
        <p class="jf-aiwf-acc__foot">
            <?php echo __('front.ai.acc_foot', [
                'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.ai.acc_docs')).'</a>',
            ]); ?>

        </p>
    </div>
</section>

<section class="jf-section jf-section--ink" id="jf-aiwf-examples" aria-labelledby="jf-aiwf-ex-title">
    <div class="jf-container">
        <div class="jf-section__head jf-section__head--wide">
            <h2 class="jf-section__title" id="jf-aiwf-ex-title"><?php echo e(__('front.ai.ex_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.ai.ex_lead')); ?></p>
        </div>

        <div class="jf-aiwf-ex">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $examples; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $example): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php $exId = 'jf-ex-'.$example['slug']; ?>
                <article class="jf-aiwf-ex__card">
                    <div class="jf-aiwf-ex__head">
                        <div>
                            <h3 class="jf-aiwf-ex__title"><?php echo e($example['title']); ?></h3>
                            <p class="jf-aiwf-ex__summary"><?php echo e($example['summary']); ?></p>
                        </div>
                        <button
                            type="button"
                            class="jf-btn jf-btn--primary"
                            data-copy
                            data-copy-target="#<?php echo e($exId); ?>"
                            data-copy-ok="<?php echo e(__('front.copy.ok')); ?>"
                            data-copy-fail="<?php echo e(__('front.copy.fail')); ?>"
                        ><?php echo e(__('front.ai.copy')); ?></button>
                    </div>
                    <label class="jf-skip" for="<?php echo e($exId); ?>"><?php echo e(__('front.ai.prompt_label', ['title' => $example['title']])); ?></label>
                    <textarea id="<?php echo e($exId); ?>" class="jf-aiwf-ex__ta" readonly rows="10"><?php echo e($example['body']); ?></textarea>
                </article>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </div>
    </div>
</section>

<section class="jf-section jf-section--ink jf-section--tight" aria-labelledby="jf-aiwf-src-title">
    <div class="jf-container">
        <details class="jf-aiwf-src">
            <summary id="jf-aiwf-src-title"><?php echo e(__('front.ai.src_summary')); ?></summary>
            <pre class="jf-code jf-aiwf-src__pre"><?php echo e($sourceMarkdown); ?></pre>
        </details>
    </div>
</section>

<section class="jf-cta" aria-labelledby="jf-aiwf-cta-title">
    <div class="jf-container jf-cta__inner">
        <div class="jf-cta__copy">
            <h2 class="jf-cta__title" id="jf-aiwf-cta-title"><?php echo e(__('front.ai.cta_title')); ?></h2>
            <p class="jf-cta__text"><?php echo e(__('front.ai.cta_text')); ?></p>
        </div>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.ai.cta_browse')); ?></a>
            <a class="jf-btn jf-btn--ghost" href="<?php echo e(url('/'.$adminPath.'/login')); ?>"><?php echo e(__('front.ai.cta_admin')); ?></a>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/ai.blade.php ENDPATH**/ ?>