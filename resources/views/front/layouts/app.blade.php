@php
    $pageTitle = trim(($title ?? '').' · '.$siteName, ' ·');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description ?? 'Laravel 12 + Filament 5 开箱后台 Starter，内置 Jalen 主题与 Foundation。' }}">
    <title>{{ $pageTitle }}</title>
    <link rel="stylesheet" href="{{ asset('css/front.css') }}">
</head>
<body class="jf-body">
<a class="jf-skip" href="#jf-main">跳到主内容</a>

<header class="jf-header">
    <div class="jf-container jf-header__inner">
        <a class="jf-brand" href="{{ route('front.home') }}">
            <img class="jf-brand__mark" src="{{ $siteLogo }}" alt="" width="32" height="32">
            <span class="jf-brand__name">{{ $siteName }}</span>
        </a>
        <nav class="jf-nav" aria-label="主导航">
            <a class="jf-nav__link {{ request()->routeIs('front.home') ? 'is-active' : '' }}" href="{{ route('front.home') }}">首页</a>
            <a class="jf-nav__link {{ request()->routeIs('front.about') ? 'is-active' : '' }}" href="{{ route('front.about') }}">关于</a>
            <a class="jf-nav__link {{ request()->routeIs('front.docs') ? 'is-active' : '' }}" href="{{ route('front.docs') }}">文档</a>
            <a class="jf-nav__cta" href="{{ url('/'.$adminPath) }}">进入后台</a>
        </nav>
    </div>
</header>

<main class="jf-main" id="jf-main">
    @yield('content')
</main>

<footer class="jf-footer">
    <div class="jf-container jf-footer__inner">
        <p class="jf-footer__copy">&copy; {{ date('Y') }} {{ $siteName }}. MIT License.</p>
        <p class="jf-footer__links">
            <a href="{{ route('front.docs') }}">开发文档入口</a>
            <span aria-hidden="true">·</span>
            <a href="{{ url('/'.$adminPath) }}">管理后台</a>
        </p>
    </div>
</footer>
</body>
</html>
