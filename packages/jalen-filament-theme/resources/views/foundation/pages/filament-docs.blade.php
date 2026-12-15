@php
    $docsCss = public_path('css/filament/filament-docs.css');
    $docsCssHref = asset('css/filament/filament-docs.css').(is_file($docsCss) ? '?v='.filemtime($docsCss) : '');
@endphp
<link rel="stylesheet" href="{{ $docsCssHref }}" data-filament-docs="sheet">

<x-filament-panels::page class="fi-docs-page">
    @if (! $this->isInstalled())
        <section class="fi-docs-empty">
            <h2>尚未同步 Filament 文档</h2>
            <p>在项目根目录执行：</p>
            <pre><code>php artisan filament:docs:sync</code></pre>
            <p>文档会下载到 <code>docs/filament/5.x</code>，然后刷新本页即可浏览。</p>
        </section>
    @else
        <div class="fi-docs-shell">
            <aside class="fi-docs-sidebar" aria-label="Filament 文档目录">
                <div class="fi-docs-sidebar__head">
                    <p class="fi-docs-kicker">Filament {{ \\Jalen\\FilamentTheme\\Foundation\\Support\\FilamentDocsCatalog::VERSION }}</p>
                    <p class="fi-docs-count">{{ $this->pageCount() }} 篇</p>
                    <input
                        type="search"
                        class="fi-docs-search"
                        placeholder="筛选目录…"
                        wire:model.live.debounce.250ms="q"
                        autocomplete="off"
                    >
                </div>

                <nav class="fi-docs-nav">
                    @forelse ($this->navigationTree() as $section => $group)
                        <details class="fi-docs-section" @if (collect($group['items'])->contains('active', true) || $q !== '') open @endif>
                            <summary>{{ $group['label'] }}</summary>
                            <ul>
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <a
                                            href="{{ $item['url'] }}"
                                            @class(['is-active' => $item['active']])
                                            wire:navigate
                                        >{{ $item['title'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @empty
                        <p class="fi-docs-nav-empty">无匹配条目</p>
                    @endforelse
                </nav>
            </aside>

            <article class="fi-docs-article">
                @if ($this->officialUrl())
                    <div class="fi-docs-toolbar">
                        <a href="{{ $this->officialUrl() }}" target="_blank" rel="noopener noreferrer">
                            官方原文
                            <span aria-hidden="true">↗</span>
                        </a>
                        <code>{{ $path }}</code>
                    </div>
                @endif

                <div class="fi-docs-prose">
                    {!! $this->documentHtml() !!}
                </div>
            </article>
        </div>
    @endif
</x-filament-panels::page>
