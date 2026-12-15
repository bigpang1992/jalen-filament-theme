@extends('front.layouts.app')

@section('content')
@php
    $siteName = config('app.name', 'Jalen Admin');
@endphp
<section class="jf-hero">
    <div class="jf-container">
        <p class="jf-eyebrow">Laravel 12 · Filament 5</p>
        <h1 class="jf-hero__title">{{ $siteName }}</h1>
        <p class="jf-hero__lead">
            开箱即用的后台 Starter：内置 Jalen 主题、Foundation（RBAC、站点设置、组件库）与离线文档浏览。
        </p>
        <div class="jf-hero__actions">
            <a class="jf-btn jf-btn--primary" href="{{ url('/'.$adminPath) }}">打开管理后台</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.docs') }}">查看文档入口</a>
        </div>
    </div>
</section>

<section class="jf-section">
    <div class="jf-container">
        <h2 class="jf-section__title">开箱能做什么</h2>
        <ul class="jf-cards">
            <li class="jf-card">
                <h3 class="jf-card__title">主题与组件</h3>
                <p class="jf-card__text">Jalen Style 主题、表单/表格布局预设，后台内可直接预览组件库。</p>
            </li>
            <li class="jf-card">
                <h3 class="jf-card__title">Foundation</h3>
                <p class="jf-card__text">仪表盘、管理员与角色权限、站点设置，按需扩展自己的业务 Resource。</p>
            </li>
            <li class="jf-card">
                <h3 class="jf-card__title">公共前台壳</h3>
                <p class="jf-card__text">本页即为 Blade SSR 示例：布局、导航与轻量 CSS，可按项目改成真正的落地页。</p>
            </li>
        </ul>
    </div>
</section>
@endsection
