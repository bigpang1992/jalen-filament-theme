

<?php
    $title = __('front.home.title');
    $description = __('front.meta.home_description');
?>

<?php $__env->startSection('content'); ?>
<section class="jf-hero" aria-labelledby="jf-hero-title">
    <div class="jf-hero__glow" aria-hidden="true"></div>
    <div class="jf-container jf-hero__grid">
        <div class="jf-hero__copy">
            <p class="jf-hero__kicker"><?php echo e(__('front.home.kicker')); ?></p>
            <h1 class="jf-hero__title" id="jf-hero-title"><?php echo e($siteName); ?></h1>
            <p class="jf-hero__lead"><?php echo e(__('front.home.lead')); ?></p>
            <div class="jf-hero__actions">
                <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.home.cta_templates')); ?></a>
                <a class="jf-btn jf-btn--ghost" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.home.cta_ai')); ?></a>
            </div>
        </div>

        <div class="jf-hero__stage" aria-hidden="true">
            <div class="jf-stage">
                <div class="jf-stage__bar">
                    <span></span><span></span><span></span>
                    <em><?php echo e(__('front.home.stage_label')); ?></em>
                </div>
                <div class="jf-stage__body">
                    <aside class="jf-stage__side">
                        <i></i><i></i><i></i><i></i>
                    </aside>
                    <div class="jf-stage__main">
                        <div class="jf-stage__metric">
                            <b></b><b></b><b></b>
                        </div>
                        <div class="jf-stage__table">
                            <span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </div>
            </div>
            <img
                class="jf-hero__art"
                src="<?php echo e(asset('images/admin-login/login_left.png')); ?>"
                alt=""
                width="420"
                height="320"
                loading="eager"
                decoding="async"
            >
        </div>
    </div>
</section>

<section class="jf-section jf-section--tight" aria-label="<?php echo e(__('front.home.keywords_label')); ?>">
    <div class="jf-container">
        <ul class="jf-stack">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = __('front.home.keywords'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $keyword): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <li><?php echo e($keyword); ?></li>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </ul>
    </div>
</section>

<section class="jf-section" aria-labelledby="jf-cap-title">
    <div class="jf-container">
        <div class="jf-section__head">
            <h2 class="jf-section__title" id="jf-cap-title"><?php echo e(__('front.home.cap_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.home.cap_lead')); ?></p>
        </div>

        <div class="jf-caps">
            <article class="jf-cap">
                <h3 class="jf-cap__title"><?php echo e(__('front.home.cap_1_title')); ?></h3>
                <p class="jf-cap__text"><?php echo e(__('front.home.cap_1_text')); ?></p>
            </article>
            <article class="jf-cap">
                <h3 class="jf-cap__title"><?php echo e(__('front.home.cap_2_title')); ?></h3>
                <p class="jf-cap__text"><?php echo e(__('front.home.cap_2_text')); ?></p>
            </article>
            <article class="jf-cap">
                <h3 class="jf-cap__title"><?php echo e(__('front.home.cap_3_title')); ?></h3>
                <p class="jf-cap__text"><?php echo e(__('front.home.cap_3_text')); ?></p>
            </article>
            <article class="jf-cap">
                <h3 class="jf-cap__title"><?php echo e(__('front.home.cap_4_title')); ?></h3>
                <p class="jf-cap__text"><?php echo e(__('front.home.cap_4_text')); ?></p>
            </article>
        </div>
    </div>
</section>

<section class="jf-section jf-section--ai" aria-labelledby="jf-ai-title">
    <div class="jf-container">
        <div class="jf-section__head">
            <h2 class="jf-section__title" id="jf-ai-title"><?php echo e(__('front.home.ai_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.home.ai_lead')); ?></p>
        </div>

        <div class="jf-ai">
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code><?php echo e(__('front.home.ai_1_title')); ?></code></h3>
                <p class="jf-ai__text"><?php echo e(__('front.home.ai_1_text')); ?></p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code><?php echo e(__('front.home.ai_2_title')); ?></code></h3>
                <p class="jf-ai__text"><?php echo e(__('front.home.ai_2_text')); ?></p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><code><?php echo e(__('front.home.ai_3_title')); ?></code></h3>
                <p class="jf-ai__text"><?php echo e(__('front.home.ai_3_text')); ?></p>
            </article>
            <article class="jf-ai__card">
                <h3 class="jf-ai__title"><?php echo e(__('front.home.ai_4_title')); ?></h3>
                <p class="jf-ai__text"><?php echo e(__('front.home.ai_4_text')); ?></p>
            </article>
        </div>

        <div class="jf-ai__foot">
            <p>
                <?php echo __('front.home.ai_foot', [
                    'ai' => '<a href="'.e(route('front.ai')).'">'.e(__('front.home.ai_link')).'</a>',
                    'docs' => '<a href="'.e(route('front.docs')).'">'.e(__('front.home.docs_link')).'</a>',
                ]); ?>

            </p>
        </div>
    </div>
</section>

<section class="jf-section jf-section--muted" aria-labelledby="jf-flow-title">
    <div class="jf-container">
        <div class="jf-section__head">
            <h2 class="jf-section__title" id="jf-flow-title"><?php echo e(__('front.home.flow_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.home.flow_lead')); ?></p>
        </div>

        <div class="jf-split">
            <pre class="jf-code jf-code--panel">composer install
composer run setup
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8002</pre>
            <div class="jf-split__aside">
                <ol class="jf-steps">
                    <li>
                        <strong><?php echo e(__('front.home.step_1_title')); ?></strong>
                        <span><?php echo __('front.home.step_1_text', [
                            'home' => '<a href="'.e(route('front.home')).'">/</a>',
                        ]); ?></span>
                    </li>
                    <li>
                        <strong><?php echo e(__('front.home.step_2_title')); ?></strong>
                        <span><?php echo __('front.home.step_2_text', [
                            'admin' => '<a href="'.e(url('/'.$adminPath.'/login')).'">'.e(__('front.nav.admin')).'</a>',
                        ]); ?></span>
                    </li>
                    <li>
                        <strong><?php echo e(__('front.home.step_3_title')); ?></strong>
                        <span><?php echo e(__('front.home.step_3_text')); ?></span>
                    </li>
                </ol>
                <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.home.flow_cta')); ?></a>
            </div>
        </div>
    </div>
</section>

<section class="jf-section" aria-labelledby="jf-bound-title">
    <div class="jf-container jf-bound">
        <div>
            <h2 class="jf-section__title" id="jf-bound-title"><?php echo e(__('front.home.bound_title')); ?></h2>
            <p class="jf-section__lead"><?php echo e(__('front.home.bound_lead')); ?></p>
        </div>
        <dl class="jf-bound__grid">
            <div>
                <dt><?php echo e(__('front.home.bound_pkg_title')); ?></dt>
                <dd><?php echo e(__('front.home.bound_pkg_text')); ?></dd>
            </div>
            <div>
                <dt><?php echo e(__('front.home.bound_app_title')); ?></dt>
                <dd><?php echo e(__('front.home.bound_app_text')); ?></dd>
            </div>
        </dl>
    </div>
</section>

<section class="jf-cta" aria-labelledby="jf-cta-title">
    <div class="jf-container jf-cta__inner">
        <div>
            <h2 class="jf-cta__title" id="jf-cta-title"><?php echo e(__('front.home.cta_title')); ?></h2>
            <p class="jf-cta__text"><?php echo e(__('front.home.cta_text')); ?></p>
        </div>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.home.cta_browse')); ?></a>
            <a class="jf-btn jf-btn--ghost" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.home.cta_ai')); ?></a>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('front.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/home.blade.php ENDPATH**/ ?>