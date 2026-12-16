<x-filament-panels::page class="jalen-catalog-page">
    <div class="jalen-catalog">
        @if ($category === null)
            <section class="jalen-catalog-intro">
                <p class="jalen-catalog-kicker">Soft+Compact 组件库</p>
                <h2>选择组件分类</h2>
                <p>
                    本页展示当前面板默认外观 <code>softCompactAppearance()</code>（暖灰底、大圆角、胶囊控件、侧栏主导航）下的 Filament 5 组件与 Jalen 增强能力。
                    每个条目有唯一编号（如 <code>JL-FIELD-UPLOAD</code>），进入分类页可看真实组件效果；沟通时直接说编号即可。
                    若需官方默认观感，可改 <code>nativeAppearance()</code>。
                </p>
            </section>

            <div class="jalen-catalog-index">
                @foreach ($this->categoryIndex() as $group)
                    <a class="jalen-catalog-index-card" href="{{ $group['url'] }}" data-icon="{{ $group['icon'] }}">
                        <span class="jalen-catalog-index-icon" aria-hidden="true">
                            @include('jalen-filament-theme::foundation.pages.partials.catalog-demos.category-icon', ['icon' => $group['icon']])
                        </span>
                        <span class="jalen-catalog-index-body">
                            <span class="jalen-catalog-index-label">{{ $group['label'] }}</span>
                            <span class="jalen-catalog-index-blurb">{{ $group['blurb'] }}</span>
                        </span>
                        <span class="jalen-catalog-index-meta">{{ $group['count'] }}</span>
                        <span class="jalen-catalog-index-go" aria-hidden="true">
                            进入
                            <svg width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h11M10 5l5 5-5 5"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        @elseif ($category === 'colors')
            <div class="jalen-rmb-page">
                @include('jalen-filament-theme::foundation.pages.partials.catalog-colors-page')
            </div>
        @else
            @php
                $items = $this->categoryItems();
                $label = \Jalen\FilamentTheme\ComponentCatalog::categoryLabel($category) ?? $category;
            @endphp

            <section class="jalen-catalog-intro jalen-catalog-intro--category">
                <a class="jalen-catalog-back" href="{{ $this->indexUrl() }}">← 返回分类</a>
                <h2>{{ $label }}</h2>
                <p>共 {{ count($items) }} 项；表单/按钮等为 Soft+Compact 下真实 Filament 组件，预览进入视口后加载。</p>
            </section>

            <div class="jalen-catalog-grid">
                @foreach ($items as $item)
                    @php
                        $eager = $this->isEagerDemo($item);
                        $ready = $eager || ! empty($loadedDemos[$item['id']]);
                        $wide = in_array((string) ($item['demo'] ?? ''), ['field-upload', 'field-upload-gallery'], true);
                    @endphp

                    <article class="jalen-catalog-item{{ $wide ? ' jalen-catalog-item--wide' : '' }}" id="{{ $item['id'] }}">
                        <div class="jalen-catalog-meta">
                            <button
                                type="button"
                                class="jalen-catalog-id"
                                title="点击复制编号"
                                x-data
                                x-on:click="window.jalenCatalogCopy(@js($item['id']), '已复制编号')"
                            >
                                <span>{{ $item['id'] }}</span>
                                <svg class="jalen-catalog-copy-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h6A1.5 1.5 0 0 1 16 3.5v10a1.5 1.5 0 0 1-1.5 1.5h-6A1.5 1.5 0 0 1 7 13.5v-10Z"/>
                                    <path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h6a1.5 1.5 0 0 0 1.5-1.5V16H8.5A3 3 0 0 1 5.5 13V6h-1Z"/>
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="jalen-catalog-name"
                                title="点击复制组件名"
                                x-data
                                x-on:click="window.jalenCatalogCopy(@js($item['name']), '已复制组件名')"
                            >
                                <span>{{ $item['name'] }}</span>
                                <svg class="jalen-catalog-copy-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h6A1.5 1.5 0 0 1 16 3.5v10a1.5 1.5 0 0 1-1.5 1.5h-6A1.5 1.5 0 0 1 7 13.5v-10Z"/>
                                    <path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h6a1.5 1.5 0 0 0 1.5-1.5V16H8.5A3 3 0 0 1 5.5 13V6h-1Z"/>
                                </svg>
                            </button>
                            <p class="jalen-catalog-summary">{{ $item['summary'] }}</p>
                        </div>

                        <div
                            class="jalen-catalog-demo"
                            @unless ($eager || $ready)
                                wire:intersect.once="loadDemo(@js($item['id']))"
                            @endunless
                        >
                            @if ($ready)
                                @include('jalen-filament-theme::foundation.pages.partials.component-library-demo', [
                                    'demo' => $item['demo'],
                                    'item' => $item,
                                ])
                            @else
                                <button
                                    type="button"
                                    class="jalen-catalog-demo-skeleton"
                                    wire:click="loadDemo(@js($item['id']))"
                                    wire:loading.attr="disabled"
                                >
                                    <span wire:loading.remove wire:target="loadDemo(@js($item['id']))">点击加载预览</span>
                                    <span wire:loading wire:target="loadDemo(@js($item['id']))">加载中…</span>
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>

    {{-- FilamentNotification.send() 的 window 事件进不了 #[On]；用 Livewire.dispatch --}}
    <script>
        window.jalenCatalogCopy = window.jalenCatalogCopy || async function (text, title) {
            const value = String(text ?? '');
            const okTitle = title || '已复制';
            const toast = (ok, body) => {
                if (typeof Livewire === 'undefined' || typeof Livewire.dispatch !== 'function') {
                    return;
                }
                Livewire.dispatch('notificationSent', {
                    notification: {
                        id: (crypto.randomUUID && crypto.randomUUID()) || String(Date.now()),
                        title: ok ? okTitle : '复制失败',
                        body: body,
                        status: ok ? 'success' : 'danger',
                        duration: ok ? 2000 : 3000,
                    },
                });
            };
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(value);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = value;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                toast(true, value);
            } catch (e) {
                toast(false, String(e?.message || e));
            }
        };
    </script>
</x-filament-panels::page>
