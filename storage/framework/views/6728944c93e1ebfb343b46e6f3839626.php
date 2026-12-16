<?php
    use App\Support\FrontLocale;

    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
    $locale = FrontLocale::normalize(app()->getLocale());
    $isRtl = FrontLocale::isRtl($locale);
?>
<!DOCTYPE html>
<html lang="<?php echo e(FrontLocale::htmlLang($locale)); ?>" dir="<?php echo e($isRtl ? 'rtl' : 'ltr'); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo e($description ?? __('front.meta.default_description')); ?>">
    <title><?php echo e($pageTitle); ?></title>
    <link rel="stylesheet" href="<?php echo e(asset('css/front.css')); ?>">
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="jf-body">
<a class="jf-skip" href="#jf-main"><?php echo e(__('front.nav.skip')); ?></a>

<header class="jf-header">
    <div class="jf-container jf-header__inner">
        <a class="jf-brand" href="<?php echo e(route('front.home')); ?>">
            <img class="jf-brand__mark" src="<?php echo e($siteLogo); ?>" alt="" width="32" height="32">
            <span class="jf-brand__name"><?php echo e($siteName); ?></span>
        </a>
        <div class="jf-header__tools">
            <nav class="jf-nav" aria-label="<?php echo e(__('front.nav.main')); ?>">
                <a class="jf-nav__link <?php echo e(request()->routeIs('front.home') ? 'is-active' : ''); ?>" href="<?php echo e(route('front.home')); ?>"><?php echo e(__('front.nav.home')); ?></a>
                <a class="jf-nav__link <?php echo e(request()->routeIs('front.templates.*') ? 'is-active' : ''); ?>" href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.nav.templates')); ?></a>
                <a class="jf-nav__link <?php echo e(request()->routeIs('front.ai') ? 'is-active' : ''); ?>" href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.nav.ai')); ?></a>
                <a class="jf-nav__link <?php echo e(request()->routeIs('front.about') ? 'is-active' : ''); ?>" href="<?php echo e(route('front.about')); ?>"><?php echo e(__('front.nav.about')); ?></a>
                <a class="jf-nav__link <?php echo e(request()->routeIs('front.docs') ? 'is-active' : ''); ?>" href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.nav.docs')); ?></a>
                <a class="jf-nav__cta" href="<?php echo e(url('/'.$adminPath)); ?>"><?php echo e(__('front.nav.admin')); ?></a>
            </nav>
            <div class="jf-locale" aria-label="<?php echo e(__('front.nav.locale')); ?>">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = FrontLocale::OPTIONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($code === $locale): ?>
                        <span class="jf-locale__item is-active" aria-current="true"><?php echo e($label); ?></span>
                    <?php else: ?>
                        <a class="jf-locale__item" href="<?php echo e(FrontLocale::switchUrl($code)); ?>" hreflang="<?php echo e(FrontLocale::htmlLang($code)); ?>"><?php echo e($label); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main class="jf-main" id="jf-main">
    <?php echo $__env->yieldContent('content'); ?>
</main>

<footer class="jf-footer">
    <div class="jf-container jf-footer__inner">
        <p class="jf-footer__copy">&copy; <?php echo e(date('Y')); ?> <?php echo e($siteName); ?>. <?php echo e(__('front.footer.license')); ?></p>
        <p class="jf-footer__links">
            <a href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.nav.templates')); ?></a>
            <span aria-hidden="true">·</span>
            <a href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.nav.ai')); ?></a>
            <span aria-hidden="true">·</span>
            <a href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.footer.docs')); ?></a>
            <span aria-hidden="true">·</span>
            <a href="<?php echo e(url('/'.$adminPath)); ?>"><?php echo e(__('front.nav.admin')); ?></a>
        </p>
    </div>
</footer>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/layouts/app.blade.php ENDPATH**/ ?>