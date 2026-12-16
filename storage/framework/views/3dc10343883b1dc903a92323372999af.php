
<?php
    $options = $getTreeOptions();
    $isDisabled = $isDisabled();
    $isSearchable = $isSearchable();
    $statePath = $getStatePath();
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
<?php $component->withAttributes(['field' => $field,'class' => 'jalen-tree-select-field']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <div
        wire:ignore.self
        x-data="{
            state: $wire.<?php echo e($applyStateBindingModifiers("\$entangle('{$statePath}')")); ?>,
            options: <?php echo \Illuminate\Support\Js::from($options)->toHtml() ?>,
            // 默认展开全部有子节点的项，避免深层选项被折叠藏住
            expandedOptionValues: <?php echo \Illuminate\Support\Js::from(
                collect($options)
                    ->filter(fn (array $option): bool => (bool) ($option['hasChildren'] ?? false))
                    ->pluck('value')
                    ->values()
                    ->all()
            )->toHtml() ?>,
            isOpen: false,
            search: '',
            panelStyle: '',
            _docCloser: null,

            init() {
                if (this.selectedOption) {
                    this.expandedOptionValues = [
                        ...new Set([...this.expandedOptionValues, ...this.selectedOption.ancestorValues]),
                    ]
                }

                this._onReposition = () => {
                    if (this.isOpen) {
                        this.placePanel()
                    }
                }

                window.addEventListener('resize', this._onReposition)
                window.addEventListener('scroll', this._onReposition, true)
            },

            destroy() {
                this.unbindDocCloser()
                window.removeEventListener('resize', this._onReposition)
                window.removeEventListener('scroll', this._onReposition, true)
            },

            unbindDocCloser() {
                if (this._docCloser) {
                    document.removeEventListener('click', this._docCloser, true)
                    this._docCloser = null
                }
            },

            bindDocCloser() {
                this.unbindDocCloser()

                this._docCloser = (event) => {
                    if (this.$refs.trigger?.contains(event.target)) {
                        return
                    }

                    if (event.target.closest?.('.jalen-tree-select__panel')) {
                        return
                    }

                    this.close()
                }

                // 错开当前 click，避免刚打开就被关掉
                setTimeout(() => {
                    if (this.isOpen && this._docCloser) {
                        document.addEventListener('click', this._docCloser, true)
                    }
                }, 0)
            },

            get selectedOption() {
                return this.options.find((option) => String(option.value) === String(this.state)) ?? null
            },

            get visibleOptions() {
                const needle = this.search.trim().toLocaleLowerCase()

                if (needle !== '') {
                    const visibleOptionValues = new Set()

                    this.options
                        .filter((option) => option.search.includes(needle))
                        .forEach((option) => {
                            visibleOptionValues.add(option.value)
                            option.ancestorValues.forEach((ancestorValue) => visibleOptionValues.add(ancestorValue))
                        })

                    return this.options.filter((option) => visibleOptionValues.has(option.value))
                }

                return this.options.filter((option) =>
                    option.ancestorValues.every((ancestorValue) => this.isExpanded(ancestorValue)),
                )
            },

            placePanel() {
                const trigger = this.$refs.trigger

                if (! trigger) {
                    return
                }

                const rect = trigger.getBoundingClientRect()
                const gap = 6
                const pad = 8
                const width = Math.min(Math.max(rect.width, 320), window.innerWidth - pad * 2)
                const left = Math.min(Math.max(pad, rect.left), window.innerWidth - width - pad)

                const spaceBelow = window.innerHeight - rect.bottom - gap - pad
                const spaceAbove = rect.top - gap - pad
                const preferBelow = spaceBelow >= 220 || spaceBelow >= spaceAbove
                const available = Math.max(160, preferBelow ? spaceBelow : spaceAbove)
                // 搜索栏约占 3.25rem；树列表吃剩余高度
                const treeMax = Math.max(140, Math.min(available - 56, Math.floor(window.innerHeight * 0.62)))

                const styles = [
                    'position:fixed',
                    `left:${left}px`,
                    `width:${width}px`,
                    'z-index:2100',
                    `--jalen-tree-select-max-h:${treeMax}px`,
                ]

                if (preferBelow) {
                    styles.push(`top:${Math.max(pad, rect.bottom + gap)}px`)
                } else {
                    styles.push(`bottom:${Math.max(pad, window.innerHeight - rect.top + gap)}px`)
                }

                this.panelStyle = styles.join(';')
            },

            open() {
                if (<?php echo \Illuminate\Support\Js::from($isDisabled)->toHtml() ?>) {
                    return
                }

                this.isOpen = true
                this.$nextTick(() => {
                    this.placePanel()
                    this.bindDocCloser()
                    this.$refs.search?.focus()
                })
            },

            close() {
                this.isOpen = false
                this.search = ''
                this.unbindDocCloser()
            },

            choose(option) {
                if (option.disabled) {
                    return
                }

                this.state = option.value
                this.close()
            },

            choosePlaceholder() {
                this.state = null
                this.close()
            },

            isExpanded(optionValue) {
                return this.expandedOptionValues.some((value) => String(value) === String(optionValue))
            },

            toggle(optionValue) {
                if (this.isExpanded(optionValue)) {
                    this.expandedOptionValues = this.expandedOptionValues.filter(
                        (value) => String(value) !== String(optionValue),
                    )

                    return
                }

                this.expandedOptionValues.push(optionValue)
            },
        }"
        x-on:keydown.escape.window="if (isOpen) close()"
        class="jalen-tree-select"
        <?php echo e($getExtraAttributeBag()); ?>

    >
        <div
            x-ref="trigger"
            class="jalen-tree-select__trigger"
        >
            <?php if (isset($component)) { $__componentOriginal505efd9768415fdb4543e8c564dad437 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal505efd9768415fdb4543e8c564dad437 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.input.wrapper','data' => ['disabled' => $isDisabled,'valid' => ! $errors->has($statePath),'xOn:focusInput.stop' => '$el.querySelector(\'.fi-select-input-btn\')?.focus()','class' => 'fi-fo-tree-select']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::input.wrapper'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['disabled' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($isDisabled),'valid' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(! $errors->has($statePath)),'x-on:focus-input.stop' => '$el.querySelector(\'.fi-select-input-btn\')?.focus()','class' => 'fi-fo-tree-select']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                <div class="fi-select-input">
                    <div class="fi-select-input-ctn">
                        <button
                            id="<?php echo e($getId()); ?>"
                            type="button"
                            role="combobox"
                            aria-haspopup="tree"
                            aria-controls="<?php echo e($getId()); ?>-tree"
                            x-bind:aria-expanded="isOpen"
                            x-bind:class="{ 'fi-disabled': <?php echo \Illuminate\Support\Js::from($isDisabled)->toHtml() ?> }"
                            x-on:click="isOpen ? close() : open()"
                            <?php if($isDisabled): echo 'disabled'; endif; ?>
                            class="fi-select-input-btn"
                        >
                            <span class="fi-select-input-value-ctn">
                                <span
                                    class="fi-select-input-value-label"
                                    x-bind:class="{ 'fi-select-input-placeholder': ! selectedOption }"
                                    x-text="selectedOption?.selectedLabel ?? <?php echo \Illuminate\Support\Js::from($getPlaceholder())->toHtml() ?>"
                                ></span>
                            </span>
                        </button>
                    </div>
                </div>
             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $attributes = $__attributesOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__attributesOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $component = $__componentOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__componentOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>
        </div>

        <template x-teleport="body">
            <div
                x-cloak
                x-show="isOpen"
                x-transition.opacity.duration.100ms
                x-bind:style="panelStyle"
                class="jalen-tree-select__panel"
            >
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($isSearchable): ?>
                    <div class="jalen-tree-select__search">
                        <?php if (isset($component)) { $__componentOriginal505efd9768415fdb4543e8c564dad437 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal505efd9768415fdb4543e8c564dad437 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.input.wrapper','data' => ['prefixIcon' => 'heroicon-m-magnifying-glass']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::input.wrapper'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix-icon' => 'heroicon-m-magnifying-glass']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                            <?php if (isset($component)) { $__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.input.index','data' => ['xRef' => 'search','xModel.debounce.150ms' => 'search','type' => 'search','placeholder' => $getSearchPrompt(),'autocomplete' => 'off']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::input'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['x-ref' => 'search','x-model.debounce.150ms' => 'search','type' => 'search','placeholder' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($getSearchPrompt()),'autocomplete' => 'off']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e)): ?>
<?php $attributes = $__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e; ?>
<?php unset($__attributesOriginal9ad6b66c56a2379ee0ba04e1e358c61e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e)): ?>
<?php $component = $__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e; ?>
<?php unset($__componentOriginal9ad6b66c56a2379ee0ba04e1e358c61e); ?>
<?php endif; ?>
                         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $attributes = $__attributesOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__attributesOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal505efd9768415fdb4543e8c564dad437)): ?>
<?php $component = $__componentOriginal505efd9768415fdb4543e8c564dad437; ?>
<?php unset($__componentOriginal505efd9768415fdb4543e8c564dad437); ?>
<?php endif; ?>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <div
                    id="<?php echo e($getId()); ?>-tree"
                    role="tree"
                    aria-label="<?php echo e($getTreeLabel()); ?>"
                    class="jalen-tree-select__tree"
                >
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($canSelectPlaceholder()): ?>
                        <button
                            type="button"
                            role="treeitem"
                            x-on:click="choosePlaceholder()"
                            x-bind:class="String(state ?? '') === '' ? 'is-selected' : ''"
                            class="jalen-tree-select__item jalen-tree-select__item--root"
                        >
                            <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-o-home','class' => 'jalen-tree-select__icon']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-o-home','class' => 'jalen-tree-select__icon']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                            <span class="jalen-tree-select__label"><?php echo e($getPlaceholder()); ?></span>
                        </button>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                    <template x-for="option in visibleOptions" :key="`${typeof option.value}:${option.value}`">
                        <div
                            role="treeitem"
                            x-bind:aria-level="option.depth + 1"
                            x-bind:aria-expanded="option.hasChildren ? isExpanded(option.value) : null"
                            x-bind:aria-disabled="option.disabled"
                            x-bind:class="{
                                'is-selected': String(option.value) === String(state),
                                'is-disabled': option.disabled,
                            }"
                            class="jalen-tree-select__item"
                        >
                            <template x-for="level in option.depth" :key="level">
                                <span aria-hidden="true" class="jalen-tree-select__indent"></span>
                            </template>

                            <button
                                x-show="option.hasChildren"
                                type="button"
                                x-on:click.stop="toggle(option.value)"
                                x-bind:aria-label="isExpanded(option.value) ? <?php echo \Illuminate\Support\Js::from(__('Collapse'))->toHtml() ?> : <?php echo \Illuminate\Support\Js::from(__('Expand'))->toHtml() ?>"
                                class="jalen-tree-select__chevron"
                            >
                                <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-chevron-right','xBind:class' => 'isExpanded(option.value) ? \'is-open\' : \'\'','class' => 'jalen-tree-select__chevron-icon']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-chevron-right','x-bind:class' => 'isExpanded(option.value) ? \'is-open\' : \'\'','class' => 'jalen-tree-select__chevron-icon']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                            </button>

                            <span x-show="! option.hasChildren" aria-hidden="true" class="jalen-tree-select__chevron-spacer"></span>

                            <button
                                type="button"
                                x-on:click="choose(option)"
                                x-bind:disabled="option.disabled"
                                class="jalen-tree-select__pick"
                            >
                                <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-o-folder','class' => 'jalen-tree-select__icon']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-o-folder','class' => 'jalen-tree-select__icon']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                                <span
                                    class="jalen-tree-select__label"
                                    x-text="option.label"
                                    x-bind:title="option.label"
                                ></span>
                                <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-m-check','xShow' => 'String(option.value) === String(state)','class' => 'jalen-tree-select__check']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-m-check','x-show' => 'String(option.value) === String(state)','class' => 'jalen-tree-select__check']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                            </button>
                        </div>
                    </template>

                    <div
                        x-show="visibleOptions.length === 0"
                        class="jalen-tree-select__empty"
                    >
                        <?php if (isset($component)) { $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.icon','data' => ['icon' => 'heroicon-o-magnifying-glass','class' => 'jalen-tree-select__empty-icon']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('filament::icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['icon' => 'heroicon-o-magnifying-glass','class' => 'jalen-tree-select__empty-icon']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $attributes = $__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__attributesOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950)): ?>
<?php $component = $__componentOriginalbfc641e0710ce04e5fe02876ffc6f950; ?>
<?php unset($__componentOriginalbfc641e0710ce04e5fe02876ffc6f950); ?>
<?php endif; ?>
                        <span x-text="search === '' ? <?php echo \Illuminate\Support\Js::from((string) $getNoOptionsMessage())->toHtml() ?> : <?php echo \Illuminate\Support\Js::from((string) $getNoSearchResultsMessage())->toHtml() ?>"></span>
                    </div>
                </div>
            </div>
        </template>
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
<?php /**PATH C:\code\2026\jalen-filament-theme\packages\jalen-filament-theme\src/../resources/views/forms/components/tree-select.blade.php ENDPATH**/ ?>