@extends('front.layouts.app')

@php
    $title = '文档';
    $description = '本地启动、打开后台与组件库的简要说明。';
@endphp

@section('content')
<section class="jf-page">
    <div class="jf-container jf-prose">
        <h1>文档入口</h1>
        <p>以下为本地开发最常用的入口；完整说明见仓库根 <code>README.md</code> 与 <code>AGENTS.md</code>。</p>

        <h2>1. 启动服务</h2>
        <pre class="jf-code">composer install
composer run setup
php artisan serve --host=127.0.0.1 --port=8002</pre>
        <p>仓库已带演示 <code>.env</code>（sqlite + APP_KEY + 默认管理员）。上线务必改口令与密钥。样式缺失时再跑 <code>composer run setup</code>（含 <code>filament:assets</code> 与 <code>jalen-assets</code>）。</p>

        <h2>2. 访问地址</h2>
        <ul>
            <li>前台首页：<a href="{{ route('front.home') }}">/</a></li>
            <li>关于页：<a href="{{ route('front.about') }}">/about</a></li>
            <li>管理后台：<a href="{{ url('/'.$adminPath) }}">/{{ $adminPath }}</a>（路径由 <code>ADMIN_PATH</code> 配置）</li>
        </ul>

        <h2>3. 后台内能力</h2>
        <ol>
            <li>使用默认管理员登录（见 README，上线务必修改密码）。</li>
            <li>打开「组件库」预览主题组件。</li>
            <li>打开「Filament 文档」浏览离线文档（完整同步：<code>php artisan filament:docs:sync</code>）。</li>
        </ol>

        <h2>4. 给 AI / Agent</h2>
        <p>
            规则在 <code>.cursor/rules/</code>，启动技能 <code>start-local-jalen-starter</code>。
            改前台时遵循 <code>front-blade.mdc</code>：视图放 <code>resources/views/front/</code>，样式放 <code>public/css/front.css</code>。
        </p>

        <p>
            <a class="jf-btn jf-btn--primary" href="{{ url('/'.$adminPath.'/login') }}">去登录后台</a>
            <a class="jf-btn jf-btn--ghost" href="{{ route('front.home') }}">返回首页</a>
        </p>
    </div>
</section>
@endsection
