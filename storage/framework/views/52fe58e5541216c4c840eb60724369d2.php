<?php
    $catalogCss = public_path('css/filament/jalen-catalog.css');
    $catalogCssHref = asset('css/filament/jalen-catalog.css').(is_file($catalogCss) ? '?v='.filemtime($catalogCss) : '');
?>
<link rel="stylesheet" href="<?php echo e($catalogCssHref); ?>" data-jalen-catalog="sheet">

<?php if (isset($component)) { $__componentOriginal166a02a7c5ef5a9331faf66fa665c256 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament-panels::components.page.index','data' => ['class' => 'jalen-catalog-page']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament-panels::page'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'jalen-catalog-page']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div class="jalen-catalog">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($category === null): ?>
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
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->categoryIndex(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <a class="jalen-catalog-index-card" href="<?php echo e($group['url']); ?>" data-icon="<?php echo e($group['icon']); ?>">
                        <span class="jalen-catalog-index-icon" aria-hidden="true">
                            <?php echo $__env->make('jalen-filament-theme::foundation.pages.partials.catalog-demos.category-icon', ['icon' => $group['icon']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </span>
                        <span class="jalen-catalog-index-body">
                            <span class="jalen-catalog-index-label"><?php echo e($group['label']); ?></span>
                            <span class="jalen-catalog-index-blurb"><?php echo e($group['blurb']); ?></span>
                        </span>
                        <span class="jalen-catalog-index-meta"><?php echo e($group['count']); ?></span>
                        <span class="jalen-catalog-index-go" aria-hidden="true">
                            进入
                            <svg width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h11M10 5l5 5-5 5"/></svg>
                        </span>
                    </a>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        <?php else: ?>
            <?php
                $items = $this->categoryItems();
                $label = \Jalen\FilamentTheme\ComponentCatalog::categoryLabel($category) ?? $category;
            ?>

            <section class="jalen-catalog-intro jalen-catalog-intro--category">
                <a class="jalen-catalog-back" href="<?php echo e($this->indexUrl()); ?>">← 返回分类</a>
                <h2><?php echo e($label); ?></h2>
                <p>共 <?php echo e(count($items)); ?> 项；表单/按钮等为 Soft+Compact 下真实 Filament 组件，预览进入视口后加载。</p>
            </section>

            <div class="jalen-catalog-grid">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php
                        $eager = $this->isEagerDemo($item);
                        $ready = $eager || ! empty($loadedDemos[$item['id']]);
                        $wide = in_array((string) ($item['demo'] ?? ''), ['field-upload', 'field-upload-gallery'], true);
                    ?>

                    <article class="jalen-catalog-item<?php echo e($wide ? ' jalen-catalog-item--wide' : ''); ?>" id="<?php echo e($item['id']); ?>">
                        <div class="jalen-catalog-meta">
                            <button
                                type="button"
                                class="jalen-catalog-id"
                                title="点击复制编号"
                                x-data
                                x-on:click="window.jalenCatalogCopy(<?php echo \Illuminate\Support\Js::from($item['id'])->toHtml() ?>, '已复制编号')"
                            >
                                <span><?php echo e($item['id']); ?></span>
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
                                x-on:click="window.jalenCatalogCopy(<?php echo \Illuminate\Support\Js::from($item['name'])->toHtml() ?>, '已复制组件名')"
                            >
                                <span><?php echo e($item['name']); ?></span>
                                <svg class="jalen-catalog-copy-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h6A1.5 1.5 0 0 1 16 3.5v10a1.5 1.5 0 0 1-1.5 1.5h-6A1.5 1.5 0 0 1 7 13.5v-10Z"/>
                                    <path d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h6a1.5 1.5 0 0 0 1.5-1.5V16H8.5A3 3 0 0 1 5.5 13V6h-1Z"/>
                                </svg>
                            </button>
                            <p class="jalen-catalog-summary"><?php echo e($item['summary']); ?></p>
                        </div>

                        <div
                            class="jalen-catalog-demo"
                            <?php if (! ($eager || $ready)): ?>
                                wire:intersect.once="loadDemo(<?php echo \Illuminate\Support\Js::from($item['id'])->toHtml() ?>)"
                            <?php endif; ?>
                        >
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($ready): ?>
                                <?php echo $__env->make('jalen-filament-theme::foundation.pages.partials.component-library-demo', [
                                    'demo' => $item['demo'],
                                    'item' => $item,
                                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="jalen-catalog-demo-skeleton"
                                    wire:click="loadDemo(<?php echo \Illuminate\Support\Js::from($item['id'])->toHtml() ?>)"
                                    wire:loading.attr="disabled"
                                >
                                    <span wire:loading.remove wire:target="loadDemo(<?php echo \Illuminate\Support\Js::from($item['id'])->toHtml() ?>)">点击加载预览</span>
                                    <span wire:loading wire:target="loadDemo(<?php echo \Illuminate\Support\Js::from($item['id'])->toHtml() ?>)">加载中…</span>
                                </button>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </article>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $attributes = $__attributesOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__attributesOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256)): ?>
<?php $component = $__componentOriginal166a02a7c5ef5a9331faf66fa665c256; ?>
<?php unset($__componentOriginal166a02a7c5ef5a9331faf66fa665c256); ?>
<?php endif; ?>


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
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/foundation/pages/component-library.blade.php ENDPATH**/ ?>