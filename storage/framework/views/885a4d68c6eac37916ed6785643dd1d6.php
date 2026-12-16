<?php
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $placeholder = $getPlaceholder() ?? '搜索或选择图标…';
    $icons = $getIcons();
    $svgMap = $getIconSvgMap();
?>

<?php if (isset($component)) { $__componentOriginal511d4862ff04963c3c16115c05a86a9d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal511d4862ff04963c3c16115c05a86a9d = $attributes; } ?>
<?php $component = Illuminate\View\DynamicComponent::resolve(['component' => $getFieldWrapperView()] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('dynamic-component'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\DynamicComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withBoundAttributes(['field']); ?>
<?php $component->withAttributes(['field' => $field]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div
        wire:ignore
        class="jalen-icon-picker"
        x-data="{
            open: false,
            q: '',
            state: $wire.<?php echo e($applyStateBindingModifiers("\$entangle('{$statePath}')")); ?>,
            svgs: <?php echo \Illuminate\Support\Js::from($svgMap)->toHtml() ?>,
            icons: <?php echo \Illuminate\Support\Js::from(collect($icons)->map(fn ($i) => ['id' => $i['id'], 'label' => $i['label']])->values()->all())->toHtml() ?>,
            get filtered() {
                const q = (this.q || '').trim().toLowerCase();
                if (! q) return this.icons;
                return this.icons.filter((i) => i.label.includes(q) || i.id.includes(q));
            },
            pick(id) {
                this.state = id;
                this.open = false;
                this.q = '';
            },
            clear() {
                this.state = null;
                this.q = '';
            },
            onType() {
                const v = (this.state || '').trim();
                if (v && ! v.startsWith('heroicon-') && v.includes('-')) {
                    // 允许手填短名时自动补 heroicon-o-
                    if (! v.startsWith('o-') && ! v.startsWith('fa')) {
                        // 保持原值；仅展示预览
                    }
                }
            }
        }"
        @keydown.escape.window="open = false"
        @click.outside="open = false"
    >
        <div class="jalen-icon-picker__control">
            <span class="jalen-icon-picker__preview" x-html="state && svgs[state] ? svgs[state] : ''"></span>
            <input
                type="text"
                class="jalen-icon-picker__input"
                x-model="state"
                @focus="open = true"
                @input="onType()"
                @keydown.enter.prevent="if (filtered.length === 1) pick(filtered[0].id)"
                placeholder="<?php echo e($placeholder); ?>"
                autocomplete="off"
                <?php if($isDisabled): echo 'disabled'; endif; ?>
                maxlength="80"
            />
            <button
                type="button"
                class="jalen-icon-picker__clear"
                x-show="state"
                x-cloak
                @click.prevent="clear()"
                <?php if($isDisabled): echo 'disabled'; endif; ?>
                title="清除"
                aria-label="清除"
            >
                ×
            </button>
            <button
                type="button"
                class="jalen-icon-picker__toggle"
                @click.prevent="open = ! open"
                <?php if($isDisabled): echo 'disabled'; endif; ?>
                title="选择图标"
                aria-label="选择图标"
            >
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" width="16" height="16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>

        <div
            class="jalen-icon-picker__panel"
            x-show="open"
            x-cloak
            x-transition.opacity.duration.100ms
        >
            <div class="jalen-icon-picker__search">
                <input
                    type="search"
                    x-model.debounce.100ms="q"
                    placeholder="筛选图标名…"
                    autocomplete="off"
                    @keydown.escape.stop="open = false"
                />
                <span class="jalen-icon-picker__count" x-text="filtered.length + ' 个'"></span>
            </div>
            <div class="jalen-icon-picker__grid">
                <template x-for="icon in filtered" :key="icon.id">
                    <button
                        type="button"
                        class="jalen-icon-picker__item"
                        :class="{ 'is-selected': state === icon.id }"
                        :title="icon.label"
                        @click.prevent="pick(icon.id)"
                        x-html="svgs[icon.id] || ''"
                    ></button>
                </template>
                <p class="jalen-icon-picker__empty" x-show="filtered.length === 0" x-cloak>无匹配图标</p>
            </div>
        </div>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $attributes = $__attributesOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__attributesOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal511d4862ff04963c3c16115c05a86a9d)): ?>
<?php $component = $__componentOriginal511d4862ff04963c3c16115c05a86a9d; ?>
<?php unset($__componentOriginal511d4862ff04963c3c16115c05a86a9d); ?>
<?php endif; ?>
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/jalen/fields/icon-picker.blade.php ENDPATH**/ ?>