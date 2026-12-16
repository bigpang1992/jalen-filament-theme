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
            <details class="jf-locale" data-jf-locale>
                <summary class="jf-locale__trigger" aria-label="<?php echo e(__('front.nav.locale')); ?>: <?php echo e(FrontLocale::label($locale)); ?>">
                    <span class="jf-locale__globe" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M3 12h18"/>
                            <path d="M12 3a14 14 0 0 1 0 18"/>
                            <path d="M12 3a14 14 0 0 0 0 18"/>
                        </svg>
                    </span>
                    <span class="jf-locale__short"><?php echo e(FrontLocale::short($locale)); ?></span>
                    <span class="jf-locale__chevron" aria-hidden="true">
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 4.5 6 7.5 9 4.5"/>
                        </svg>
                    </span>
                </summary>
                <ul class="jf-locale__menu" role="listbox" aria-label="<?php echo e(__('front.nav.locale')); ?>">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = FrontLocale::OPTIONS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <li role="none">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($code === $locale): ?>
                                <span class="jf-locale__option is-active" role="option" aria-selected="true" aria-current="true">
                                    <span class="jf-locale__code"><?php echo e(FrontLocale::short($code)); ?></span>
                                    <span class="jf-locale__label"><?php echo e($label); ?></span>
                                    <span class="jf-locale__check" aria-hidden="true">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 12.5 10 17.5 19 7"/>
                                        </svg>
                                    </span>
                                </span>
                            <?php else: ?>
                                <a class="jf-locale__option" role="option" aria-selected="false" href="<?php echo e(FrontLocale::switchUrl($code)); ?>" hreflang="<?php echo e(FrontLocale::htmlLang($code)); ?>">
                                    <span class="jf-locale__code"><?php echo e(FrontLocale::short($code)); ?></span>
                                    <span class="jf-locale__label"><?php echo e($label); ?></span>
                                </a>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </li>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </ul>
            </details>
        </div>
    </div>
</header>

<main class="jf-main" id="jf-main">
    <?php echo $__env->yieldContent('content'); ?>
</main>

<footer class="jf-footer">
    <div class="jf-container">
        <div class="jf-footer__top">
            <div class="jf-footer__brand">
                <img class="jf-footer__mark" src="<?php echo e($siteLogo); ?>" alt="" width="36" height="36">
                <div>
                    <p class="jf-footer__name"><?php echo e($siteName); ?></p>
                    <p class="jf-footer__tag">Laravel 12 · Filament 5 · Agent-ready Starter</p>
                </div>
            </div>
            <nav class="jf-footer__cols" aria-label="<?php echo e(__('front.nav.main')); ?>">
                <div class="jf-footer__col">
                    <p class="jf-footer__heading"><?php echo e(__('front.nav.templates')); ?></p>
                    <a href="<?php echo e(route('front.templates.index')); ?>"><?php echo e(__('front.nav.templates')); ?></a>
                    <a href="<?php echo e(route('front.ai')); ?>"><?php echo e(__('front.nav.ai')); ?></a>
                </div>
                <div class="jf-footer__col">
                    <p class="jf-footer__heading"><?php echo e(__('front.nav.docs')); ?></p>
                    <a href="<?php echo e(route('front.docs')); ?>"><?php echo e(__('front.footer.docs')); ?></a>
                    <a href="<?php echo e(route('front.about')); ?>"><?php echo e(__('front.nav.about')); ?></a>
                </div>
                <div class="jf-footer__col">
                    <p class="jf-footer__heading"><?php echo e(__('front.nav.admin')); ?></p>
                    <a href="<?php echo e(url('/'.$adminPath)); ?>"><?php echo e(__('front.nav.admin')); ?></a>
                </div>
            </nav>
        </div>
        <div class="jf-footer__bottom">
            <p class="jf-footer__copy">&copy; <?php echo e(date('Y')); ?> · <?php echo e(__('front.footer.license')); ?></p>
        </div>
    </div>
</footer>
<script src="<?php echo e(asset('js/front-locale.js')); ?>" defer></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/front/layouts/app.blade.php ENDPATH**/ ?>