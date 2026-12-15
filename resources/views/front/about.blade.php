@extends('front.layouts.app')

@php
    $title = '关于';
    $description = '了解 Jalen Filament Starter 的定位与技术栈。';
@endphp

@section('content')
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1>关于本 Starter</h1>
        <p>
            <strong>{{ config('app.name', 'Jalen Admin') }}</strong> 是面向开发者的开源后台起点：
            Laravel 12 应用壳 + Composer 包 <code>jalen/filament-theme</code>（主题与 Foundation）。
        </p>
        <p>
            前台仅提供最小公共页，方便本地打开 <code>/</code> 确认服务可用；业务页面请按自己的产品扩展，
            不要把本仓当成完整电商或内容站模板。
        </p>
        <h2>技术栈</h2>
        <ul>
            <li>PHP 8.3+、Laravel 12、Filament 5</li>
            <li>Blade SSR 公共页（无强制前端构建链）</li>
            <li>默认 SQLite；可按需切换 MySQL</li>
        </ul>
        <p>
            <a class="jf-btn jf-btn--primary" href="{{ url('/'.$adminPath) }}">进入后台</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.docs') }}">文档入口</a>
        </p>
    </div>
</section>
@endsection
