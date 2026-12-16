<?php
    /**
     * 错误页公共布局（必须自包含）。
     *
     * 约束：不查库、样式内联、noindex；后台路径取自 config('jalen-foundation.admin_path')。
     * 前台与全站一致使用中文文案（$front / $zh）。
     */
    $front = $front ?? [];
    $zh = $zh ?? [];
    $icon = $icon ?? null;
    $siteName = (string) config('app.name', 'Jalen');

    $adminPath = trim((string) config('jalen-foundation.admin_path', 'j7p3w8'), '/');
    $adminHome = '/'.($adminPath !== '' ? $adminPath : 'j7p3w8');
    $adminLogin = $adminHome.'/login';

    $referer = (string) request()->headers->get('referer');
    $refererPath = (string) parse_url($referer, PHP_URL_PATH);
    $isAdmin = $adminPath !== ''
        && (
            request()->is($adminPath)
            || request()->is($adminPath.'/*')
            || $refererPath === '/'.$adminPath
            || str_starts_with($refererPath, '/'.$adminPath.'/')
        );

    $defaults = ['heading' => '出错了', 'lead' => '', 'actions' => []];
    $copy = array_merge($defaults, $isAdmin ? $zh : ($front ?: $zh));

    $homeUrl = $isAdmin ? $adminHome : '/';
    $currentUrl = url()->current();
    $previousUrl = url()->previous();
    $backUrl = ($previousUrl !== '' && $previousUrl !== $currentUrl) ? $previousUrl : $homeUrl;

    $resolve = static fn (?string $url): string => match ($url) {
        ':home' => '/',
        ':admin' => $adminHome,
        ':admin-login' => $adminLogin,
        ':current' => $currentUrl,
        default => ($url !== null && $url !== '') ? $url : '/',
    };

    $navLinks = $isAdmin
        ? [['label' => '仪表盘', 'url' => $adminHome], ['label' => '前台首页', 'url' => '/']]
        : [
            ['label' => '首页', 'url' => '/'],
            ['label' => '关于', 'url' => '/about'],
            ['label' => '文档', 'url' => '/docs'],
        ];

    $quickLinks = $isAdmin
        ? [
            ['label' => '返回仪表盘', 'url' => $adminHome, 'icon' => 'grid'],
            ['label' => '前台首页', 'url' => '/', 'icon' => 'home'],
            ['label' => '重新登录', 'url' => $adminLogin, 'icon' => 'login'],
        ]
        : [
            ['label' => '返回首页', 'url' => '/', 'icon' => 'home'],
            ['label' => '开发文档', 'url' => '/docs', 'icon' => 'book'],
            ['label' => '进入后台', 'url' => $adminHome, 'icon' => 'grid'],
        ];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#15202b">
    <meta name="color-scheme" content="light">
    <title><?php echo e($code); ?> · <?php echo e($copy['heading']); ?> · <?php echo e($siteName); ?></title>
    <link rel="icon" href="<?php echo e(asset('favicon.ico')); ?>" sizes="any">
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        :root {
            --ec-navy: #134e4a;
            --ec-navy-soft: #0f766e;
            --ec-ink: #15202b;
            --ec-accent: #0f766e;
            --ec-accent-strong: #0b5f58;
            --ec-accent-ink: #0b5f58;
            --ec-accent-soft: #d8f3ef;
            --ec-bg: #f3f5f8;
            --ec-surface: #ffffff;
            --ec-surface-2: #eef2f6;
            --ec-line: #d7dee8;
            --ec-line-soft: #e8edf3;
            --ec-text: #15202b;
            --ec-text-2: #5b6b7c;
            --ec-text-3: #6b7a8a;
            --ec-success: #0f766e;
            --ec-font: "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
            --ec-font-display: "Segoe UI", "PingFang SC", "Microsoft YaHei", -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
            --ec-font-mono: ui-monospace, "Cascadia Code", Consolas, monospace;
            --ec-radius: 14px;
            --ec-radius-control: 12px;
            --ec-radius-panel: 22px;
            --ec-shadow-2: 0 12px 40px rgba(15, 32, 42, 0.08);
            --ec-ease: cubic-bezier(.16, .84, .28, 1);
            --ec-gutter: 18px;
            --ec-header-h: 60px;
        }

        html { -webkit-text-size-adjust: 100%; }
        html, body { height: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: var(--ec-font);
            font-size: 14px;
            line-height: 1.65;
            color: var(--ec-text);
            background:
                radial-gradient(1200px 500px at 10% -10%, rgba(15, 118, 110, 0.12), transparent 60%),
                radial-gradient(900px 420px at 100% 0%, rgba(15, 32, 42, 0.08), transparent 55%),
                var(--ec-bg);
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }

        h1, p { margin: 0; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; color: inherit; }
        svg { flex: none; }
        :focus-visible { outline: 2px solid var(--ec-accent); outline-offset: 3px; border-radius: 4px; }
        ::selection { background: var(--ec-accent-soft); color: var(--ec-ink); }

        .ec-app { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }

        .ec-skip {
            position: absolute; left: 12px; top: -64px; z-index: 30;
            padding: 10px 14px; border-radius: 8px;
            background: var(--ec-ink); color: #fff; font-size: 13px; font-weight: 600;
            transition: top .16s var(--ec-ease);
        }
        .ec-skip:focus { top: 12px; }

        .ec-header {
            position: sticky; top: 0; z-index: 20;
            border-bottom: 1px solid var(--ec-line);
            background: rgba(243, 245, 248, .86);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            color: var(--ec-text);
        }
        .ec-header__inner {
            display: flex; align-items: center; gap: 8px;
            width: 100%; max-width: 1080px; min-height: var(--ec-header-h);
            margin: 0 auto; padding: 0 var(--ec-gutter);
        }
        .ec-brand {
            display: inline-flex; align-items: center; gap: 0; min-height: 44px;
            font-family: var(--ec-font-display);
            font-size: 18px; font-weight: 700; letter-spacing: -.02em;
            color: var(--ec-text); white-space: nowrap;
        }
        .ec-brand::before {
            content: ""; flex: none; width: 9px; height: 9px; margin-right: 9px; border-radius: 2px;
            background: var(--ec-accent); box-shadow: 0 0 0 4px var(--ec-accent-soft);
        }
        .ec-brand em {
            margin-left: 8px; font-style: normal; padding: 2px 8px; border: 1px solid var(--ec-line);
            border-radius: 999px; font-family: var(--ec-font-mono);
            font-size: 10px; font-weight: 500; letter-spacing: .06em;
            color: var(--ec-text-3);
        }
        .ec-nav { display: none; align-items: center; gap: 2px; margin-left: auto; }
        .ec-nav a {
            display: inline-flex; align-items: center; min-height: 44px; padding: 0 12px;
            border-radius: 8px; font-size: 13px; font-weight: 500; color: var(--ec-text-2);
            transition: color .16s var(--ec-ease), background-color .16s var(--ec-ease);
        }
        .ec-nav a:hover { color: var(--ec-text); background: var(--ec-surface-2); }
        .ec-header__home {
            display: inline-flex; align-items: center; justify-content: center;
            width: 44px; height: 44px; margin-left: auto;
            border: 1px solid var(--ec-line); border-radius: 50%;
            background: rgba(255, 255, 255, .7); color: var(--ec-text);
            transition: border-color .16s var(--ec-ease), color .16s var(--ec-ease), background-color .16s var(--ec-ease);
        }
        .ec-header__home:hover { border-color: var(--ec-accent); background: var(--ec-surface); color: var(--ec-accent); }
        .ec-header__home svg { width: 20px; height: 20px; }

        .ec-main {
            flex: 1 0 auto; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 20px;
            width: 100%; max-width: 920px; margin: 0 auto;
            padding: 32px var(--ec-gutter) 40px;
        }

        .ec-card {
            position: relative; width: 100%; max-width: 620px; overflow: hidden;
            padding: 36px 20px 28px; text-align: center;
            border: 1px solid var(--ec-line); border-radius: 18px;
            background: var(--ec-surface);
            box-shadow: var(--ec-shadow-2);
            animation: ec-rise .22s var(--ec-ease) both;
        }
        .ec-card::after {
            content: ""; position: absolute; top: -140px; left: 50%;
            width: 340px; height: 240px; transform: translateX(-50%);
            background: radial-gradient(closest-side, rgba(15, 118, 110, .14), transparent);
            pointer-events: none;
        }
        .ec-card > * { position: relative; z-index: 1; }

        .ec-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 52px; height: 52px; margin-bottom: 14px;
            border: 1px solid rgba(15, 118, 110, .35); border-radius: 16px;
            background: var(--ec-accent-soft); color: var(--ec-accent-ink);
        }
        .ec-icon svg { width: 24px; height: 24px; }

        .ec-code {
            font-family: var(--ec-font-display);
            font-size: clamp(56px, 14vw, 96px); font-weight: 700; line-height: 1;
            letter-spacing: -.05em; font-variant-numeric: tabular-nums; color: var(--ec-text);
        }

        .ec-card h1 {
            margin-top: 14px; font-size: clamp(20px, 4vw, 26px); font-weight: 700;
            line-height: 1.25; letter-spacing: -.015em; text-wrap: balance;
        }

        .ec-lead {
            max-width: 46ch; margin: 10px auto 0;
            font-size: 14px; line-height: 1.7; color: var(--ec-text-2); text-wrap: pretty;
        }

        .ec-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 24px; }

        .ec-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 46px; padding: 0 20px; border: 1px solid transparent;
            border-radius: var(--ec-radius-control); cursor: pointer;
            font-size: 14px; font-weight: 600; text-align: center;
            transition: transform .16s var(--ec-ease), box-shadow .16s var(--ec-ease),
                        background-color .16s var(--ec-ease), border-color .16s var(--ec-ease), color .16s var(--ec-ease);
        }
        .ec-btn svg { width: 17px; height: 17px; }
        .ec-btn--primary {
            background: var(--ec-accent); color: #fff;
            box-shadow: 0 1px 0 rgba(15, 32, 42, .06);
        }
        .ec-btn--primary:hover { background: var(--ec-accent-strong); }
        .ec-btn--ghost { border-color: var(--ec-line); background: var(--ec-surface); color: var(--ec-text); }
        .ec-btn--ghost:hover { border-color: var(--ec-accent); color: var(--ec-accent); }
        .ec-btn:hover { transform: translateY(-1px); box-shadow: var(--ec-shadow-2); }
        .ec-btn:active { transform: none; }
        .ec-btn.is-busy { opacity: .78; pointer-events: none; }
        .ec-btn.is-busy svg { animation: ec-spin .8s linear infinite; }
        .ec-btn[aria-disabled="true"] { opacity: .5; cursor: not-allowed; pointer-events: none; }

        .ec-back {
            display: inline-flex; align-items: center; gap: 6px; min-height: 44px; margin-top: 16px;
            font-size: 13px; font-weight: 600; color: var(--ec-text-3);
            transition: color .16s var(--ec-ease);
        }
        .ec-back svg { width: 15px; height: 15px; }
        .ec-back:hover { color: var(--ec-accent); }

        .ec-wait {
            display: inline-flex; align-items: center; gap: 8px; margin-top: 16px;
            padding: 8px 14px; border: 1px solid rgba(15, 118, 110, .35); border-radius: 999px;
            background: var(--ec-accent-soft); color: var(--ec-accent-ink);
            font-size: 12px; font-weight: 600;
        }
        .ec-wait__dot {
            width: 7px; height: 7px; border-radius: 50%; background: var(--ec-accent-strong);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, .18);
            animation: ec-pulse 1.4s ease-in-out infinite;
        }
        .ec-wait.is-ready { border-color: rgba(15, 118, 110, .35); background: #e6f5f2; color: #0b5f58; }
        .ec-wait.is-ready .ec-wait__dot { background: var(--ec-success); box-shadow: 0 0 0 3px rgba(15, 118, 110, .15); animation: none; }

        .ec-hint {
            position: relative; margin-top: 18px; padding: 11px 13px 11px 34px;
            border: 1px solid var(--ec-line-soft); border-radius: 10px;
            background: var(--ec-surface-2);
            font-size: 12.5px; line-height: 1.6; color: var(--ec-text-2); text-align: left;
        }
        .ec-hint::before {
            content: "i"; position: absolute; left: 12px; top: 13px;
            display: inline-flex; align-items: center; justify-content: center;
            width: 15px; height: 15px; border: 1px solid currentColor; border-radius: 50%;
            font-size: 9px; font-weight: 700; line-height: 1;
        }
        .ec-hint a {
            color: var(--ec-accent); font-weight: 600; white-space: nowrap;
            text-decoration: underline; text-underline-offset: 2px;
        }

        .ec-links {
            display: grid; grid-template-columns: 1fr; gap: 8px;
            width: 100%; max-width: 620px; margin: 0; padding: 0; list-style: none;
        }
        .ec-link {
            display: flex; align-items: center; gap: 10px; min-height: 52px; padding: 10px 14px;
            border: 1px solid var(--ec-line); border-radius: var(--ec-radius);
            background: rgba(255, 255, 255, .72);
            transition: border-color .16s var(--ec-ease), background-color .16s var(--ec-ease), transform .16s var(--ec-ease);
        }
        .ec-link:hover { border-color: var(--ec-accent); background: var(--ec-surface); transform: translateY(-1px); }
        .ec-link > svg:first-child { width: 19px; height: 19px; color: var(--ec-accent); }
        .ec-link span { font-size: 13px; font-weight: 600; color: var(--ec-text); }
        .ec-link__arrow { width: 15px; height: 15px; margin-left: auto; color: var(--ec-text-3); }

        .ec-ref {
            max-width: 100%; font-size: 11px; line-height: 1.6; color: var(--ec-text-3);
            text-align: center; overflow-wrap: anywhere;
        }
        .ec-ref b { font-weight: 600; color: var(--ec-text-2); }

        .ec-footer { border-top: 1px solid var(--ec-line); background: var(--ec-ink); color: rgba(255, 255, 255, .62); }
        .ec-footer__inner {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 6px 16px; width: 100%; max-width: 1080px; margin: 0 auto;
            padding: 16px var(--ec-gutter) calc(16px + env(safe-area-inset-bottom));
            font-size: 11px; line-height: 1.6;
        }
        .ec-footer__inner span:last-child { color: rgba(255, 255, 255, .42); }

        @keyframes ec-rise {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: none; }
        }
        @keyframes ec-spin { to { transform: rotate(360deg); } }
        @keyframes ec-pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: .55; transform: scale(.82); }
        }

        @media (min-width: 640px) {
            :root { --ec-gutter: 24px; }
            .ec-main { padding: 40px var(--ec-gutter) 56px; }
            .ec-card { padding: 44px 32px 34px; border-radius: var(--ec-radius-panel); }
            .ec-lead { font-size: 15px; }
            .ec-actions { flex-direction: row; justify-content: center; flex-wrap: wrap; }
            .ec-btn { min-width: 150px; }
            .ec-links { grid-template-columns: repeat(3, 1fr); }
        }

        @media (min-width: 1024px) {
            :root { --ec-gutter: 32px; --ec-header-h: 64px; }
            .ec-main { padding: 56px var(--ec-gutter) 72px; gap: 24px; }
            .ec-nav { display: flex; }
            .ec-header__home { display: none; }
        }

        @media (max-width: 359px) {
            .ec-card { padding: 30px 16px 24px; }
            .ec-btn { padding: 0 14px; }
        }

        @media (hover: none) {
            .ec-btn:hover, .ec-link:hover { transform: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            .ec-card { animation: none; }
            .ec-wait__dot { animation: none; }
            .ec-btn.is-busy svg { animation: none; }
        }

        @media (forced-colors: active) {
            .ec-code { color: CanvasText; }
        }
    </style>
</head>
<body>
<a class="ec-skip" href="#ec-main">跳到主要内容</a>
<div class="ec-app">
    <header class="ec-header">
        <div class="ec-header__inner">
            <a class="ec-brand" href="<?php echo e($homeUrl); ?>">
                <?php echo e($siteName); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isAdmin): ?><em>内容管理</em><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </a>

            <nav class="ec-nav" aria-label="<?php echo e($isAdmin ? '后台导航' : '主导航'); ?>">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $navLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <a href="<?php echo e($link['url']); ?>"><?php echo e($link['label']); ?></a>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </nav>

            <a class="ec-header__home" href="<?php echo e($homeUrl); ?>" aria-label="<?php echo e($isAdmin ? '返回仪表盘' : '返回首页'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3.5 10.5 12 3.5l8.5 7"/>
                    <path d="M5.5 9.5V20h13V9.5"/>
                    <path d="M10 20v-5.5h4V20"/>
                </svg>
            </a>
        </div>
    </header>

    <main class="ec-main" id="ec-main">
        <section class="ec-card" aria-labelledby="ec-title">
            <span class="ec-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                     stroke-linecap="round" stroke-linejoin="round">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php switch($icon):
                        case ('search'): ?>
                            <circle cx="11" cy="11" r="7.5"/>
                            <path d="m20 20-4.2-4.2"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('lock'): ?>
                            <rect x="4.5" y="10" width="15" height="10.5" rx="2.5"/>
                            <path d="M8 10V7.5a4 4 0 0 1 8 0V10"/>
                            <path d="M12 14v2.5"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('user'): ?>
                            <circle cx="12" cy="8" r="3.8"/>
                            <path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('clock'): ?>
                            <circle cx="12" cy="12" r="8.5"/>
                            <path d="M12 7.5V12l3 2"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('hourglass'): ?>
                            <path d="M7 3.5h10M7 20.5h10"/>
                            <path d="M8 3.5v3.2c0 1.4.7 2.7 1.9 3.5L12 12l-2.1 1.8A4.3 4.3 0 0 0 8 17.3v3.2"/>
                            <path d="M16 3.5v3.2c0 1.4-.7 2.7-1.9 3.5L12 12l2.1 1.8a4.3 4.3 0 0 1 1.9 3.5v3.2"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('alert'): ?>
                            <path d="M12 4.2 21 19.5H3z"/>
                            <path d="M12 9.5v4.2M12 17h.01"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('tools'): ?>
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M12 4.5v2M12 17.5v2M4.5 12h2M17.5 12h2M6.7 6.7l1.4 1.4M15.9 15.9l1.4 1.4M17.3 6.7l-1.4 1.4M8.1 15.9l-1.4 1.4"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php case ('ban'): ?>
                            <circle cx="12" cy="12" r="8.5"/>
                            <path d="m6 6 12 12"/>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php default: ?>
                            <circle cx="12" cy="12" r="8.5"/>
                            <path d="M12 8v4.5M12 16h.01"/>
                    <?php endswitch; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </svg>
            </span>

            <p class="ec-code"><?php echo e($code); ?></p>
            <h1 id="ec-title"><?php echo e($copy['heading']); ?></h1>
            <p class="ec-lead"><?php echo e($copy['lead']); ?></p>

            <div class="ec-actions">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $copy['actions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php if(($action['style'] ?? '') === 'link'): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php continue; ?><?php endif; ?>

                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($action['retry'])): ?>
                        <a class="ec-btn ec-btn--primary"
                           href="<?php echo e($resolve($action['url'] ?? ':current')); ?>"
                           data-ec-retry
                           data-ec-busy="正在重试…"
                           <?php if(!empty($copy['cooldown'])): ?> data-ec-retry-gated <?php endif; ?>>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 11a8 8 0 1 0-2.3 6.3"/>
                                <path d="M20 4.5V11h-6.3"/>
                            </svg>
                            <span data-ec-retry-label><?php echo e($action['label']); ?></span>
                        </a>
                    <?php elseif(!empty($action['back'])): ?>
                        <a class="ec-btn ec-btn--<?php echo e($action['style'] ?? 'ghost'); ?>" href="<?php echo e($backUrl); ?>" data-ec-back>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m11 6-6 6 6 6"/>
                                <path d="M5 12h14"/>
                            </svg>
                            <span><?php echo e($action['label']); ?></span>
                        </a>
                    <?php else: ?>
                        <a class="ec-btn ec-btn--<?php echo e($action['style'] ?? 'ghost'); ?>" href="<?php echo e($resolve($action['url'] ?? ':home')); ?>">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php switch($action['icon'] ?? ''):
                                case ('home'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3.5 10.5 12 3.5l8.5 7"/>
                                        <path d="M5.5 9.5V20h13V9.5"/>
                                    </svg>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                                <?php case ('login'): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 4.5h4.5v15H14"/>
                                        <path d="M4.5 12h10"/>
                                        <path d="m11 8.5 3.5 3.5-3.5 3.5"/>
                                    </svg>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                            <?php endswitch; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <span><?php echo e($action['label']); ?></span>
                        </a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($copy['cooldown'])): ?>
                <?php
                    $waitText = $copy['cooldown_text'] ?? '请在 :seconds 秒后重试。';
                    $waitSeconds = (int) $copy['cooldown'];
                ?>
                <p class="ec-wait"
                   data-ec-cooldown="<?php echo e($waitSeconds); ?>"
                   data-ec-tpl="<?php echo e($waitText); ?>"
                   data-ec-ready="<?php echo e($copy['cooldown_ready'] ?? ''); ?>">
                    <span class="ec-wait__dot" aria-hidden="true"></span>
                    <span data-ec-cooldown-text><?php echo e(str_replace(':seconds', (string) $waitSeconds, $waitText)); ?></span>
                </p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $copy['actions']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($action['style'] ?? '') === 'link'): ?>
                    <a class="ec-back" href="<?php echo e($backUrl); ?>" data-ec-back>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m11 6-6 6 6 6"/>
                            <path d="M5 12h14"/>
                        </svg>
                        <span><?php echo e($action['label']); ?></span>
                    </a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($copy['hint'])): ?>
                <p class="ec-hint"><?php echo $copy['hint']; ?></p>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </section>

        <nav class="ec-links" aria-label="<?php echo e($isAdmin ? '快捷入口' : '推荐链接'); ?>">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $quickLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                <a class="ec-link" href="<?php echo e($link['url']); ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php switch($link['icon']):
                            case ('home'): ?>
                                <path d="M3.5 10.5 12 3.5l8.5 7"/>
                                <path d="M5.5 9.5V20h13V9.5"/>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                            <?php case ('grid'): ?>
                                <rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/>
                                <rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/>
                                <rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/>
                                <rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                            <?php case ('book'): ?>
                                <path d="M4.5 5.5c2.5-1 5-1 7.5.5v13c-2.5-1.5-5-1.5-7.5-.5z"/>
                                <path d="M19.5 5.5c-2.5-1-5-1-7.5.5v13c2.5-1.5 5-1.5 7.5-.5z"/>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                            <?php case ('help'): ?>
                                <circle cx="12" cy="12" r="8.5"/>
                                <path d="M9.6 9.4a2.5 2.5 0 1 1 3.6 2.3c-.8.4-1.2 1-1.2 1.9"/>
                                <path d="M12 17h.01"/>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                            <?php case ('login'): ?>
                                <path d="M14 4.5h4.5v15H14"/>
                                <path d="M4.5 12h10"/>
                                <path d="m11 8.5 3.5 3.5-3.5 3.5"/>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?><?php break; ?>
                        <?php endswitch; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </svg>
                    <span><?php echo e($link['label']); ?></span>
                    <svg class="ec-link__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 6 6 6-6 6"/>
                    </svg>
                </a>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </nav>

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!empty($copy['ref'])): ?>
            <p class="ec-ref">
                参考编号 <b><?php echo e($code); ?></b>
                · <?php echo e(now()->format('Y-m-d H:i')); ?>

                · <?php echo e(request()->path()); ?>

            </p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </main>

    <footer class="ec-footer">
        <div class="ec-footer__inner">
            <span>&copy; <?php echo e(now()->year); ?> <?php echo e($siteName); ?>. MIT License.</span>
            <span><?php echo e($isAdmin ? 'Jalen 内容管理' : 'Laravel 12 · Filament 5 Starter'); ?></span>
        </div>
    </footer>
</div>

<script>
    (function () {
        document.querySelectorAll('[data-ec-back]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var sameOrigin = false;
                try {
                    sameOrigin = document.referrer.indexOf(window.location.origin) === 0;
                } catch (error) {
                    sameOrigin = false;
                }

                if (window.history.length > 1 && sameOrigin) {
                    event.preventDefault();
                    window.history.back();
                }
            });
        });

        document.querySelectorAll('[data-ec-retry]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (link.getAttribute('aria-disabled') === 'true') {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();

                var label = link.querySelector('[data-ec-retry-label]');
                if (label) {
                    label.textContent = link.getAttribute('data-ec-busy') || '正在重试…';
                }

                link.classList.add('is-busy');
                link.setAttribute('aria-busy', 'true');

                window.setTimeout(function () {
                    window.location.reload();
                }, 200);
            });
        });

        document.querySelectorAll('[data-ec-cooldown]').forEach(function (box) {
            var left = parseInt(box.getAttribute('data-ec-cooldown'), 10) || 0;
            var text = box.querySelector('[data-ec-cooldown-text]');
            var template = box.getAttribute('data-ec-tpl') || '';
            var readyText = box.getAttribute('data-ec-ready') || '';
            var gated = document.querySelectorAll('[data-ec-retry-gated]');

            function setGated(locked) {
                gated.forEach(function (link) {
                    if (locked) {
                        link.setAttribute('aria-disabled', 'true');
                        link.setAttribute('tabindex', '-1');
                    } else {
                        link.removeAttribute('aria-disabled');
                        link.removeAttribute('tabindex');
                    }
                });
            }

            function tick() {
                if (left <= 0) {
                    setGated(false);
                    box.classList.add('is-ready');
                    if (text && readyText) {
                        text.textContent = readyText;
                    }
                    return;
                }

                if (text) {
                    text.textContent = template.replace(':seconds', left);
                }

                left -= 1;
                window.setTimeout(tick, 1000);
            }

            setGated(left > 0);
            tick();
        });
    })();
</script>
</body>
</html><?php /**PATH C:\code\2026\jalen-filament-theme\resources\views/errors/layout.blade.php ENDPATH**/ ?>