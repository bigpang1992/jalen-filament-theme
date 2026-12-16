{{--
  自定义 TreeSelect：不依赖 filament-tree 未打全的 Tailwind utility。
  下拉 x-teleport 到 body + position:fixed，避免 JL-FORM-ROW Fieldset/Grid 裁切与层叠错乱。
--}}
@php
    $options = $getTreeOptions();
    $isDisabled = $isDisabled();
    $isSearchable = $isSearchable();
    $statePath = $getStatePath();
@endphp

<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
    class="jalen-tree-select-field"
>
    <div
        wire:ignore.self
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            options: @js($options),
            // 默认展开全部有子节点的项，避免深层选项被折叠藏住
            expandedOptionValues: @js(
                collect($options)
                    ->filter(fn (array $option): bool => (bool) ($option['hasChildren'] ?? false))
                    ->pluck('value')
                    ->values()
                    ->all()
            ),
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
                if (@js($isDisabled)) {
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
        {{ $getExtraAttributeBag() }}
    >
        <div
            x-ref="trigger"
            class="jalen-tree-select__trigger"
        >
            <x-filament::input.wrapper
                :disabled="$isDisabled"
                :valid="! $errors->has($statePath)"
                x-on:focus-input.stop="$el.querySelector('.fi-select-input-btn')?.focus()"
                class="fi-fo-tree-select"
            >
                <div class="fi-select-input">
                    <div class="fi-select-input-ctn">
                        <button
                            id="{{ $getId() }}"
                            type="button"
                            role="combobox"
                            aria-haspopup="tree"
                            aria-controls="{{ $getId() }}-tree"
                            x-bind:aria-expanded="isOpen"
                            x-bind:class="{ 'fi-disabled': @js($isDisabled) }"
                            x-on:click="isOpen ? close() : open()"
                            @disabled($isDisabled)
                            class="fi-select-input-btn"
                        >
                            <span class="fi-select-input-value-ctn">
                                <span
                                    class="fi-select-input-value-label"
                                    x-bind:class="{ 'fi-select-input-placeholder': ! selectedOption }"
                                    x-text="selectedOption?.selectedLabel ?? @js($getPlaceholder())"
                                ></span>
                            </span>
                        </button>
                    </div>
                </div>
            </x-filament::input.wrapper>
        </div>

        <template x-teleport="body">
            <div
                x-cloak
                x-show="isOpen"
                x-transition.opacity.duration.100ms
                x-bind:style="panelStyle"
                class="jalen-tree-select__panel"
            >
                @if ($isSearchable)
                    <div class="jalen-tree-select__search">
                        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                            <x-filament::input
                                x-ref="search"
                                x-model.debounce.150ms="search"
                                type="search"
                                :placeholder="$getSearchPrompt()"
                                autocomplete="off"
                            />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <div
                    id="{{ $getId() }}-tree"
                    role="tree"
                    aria-label="{{ $getTreeLabel() }}"
                    class="jalen-tree-select__tree"
                >
                    @if ($canSelectPlaceholder())
                        <button
                            type="button"
                            role="treeitem"
                            x-on:click="choosePlaceholder()"
                            x-bind:class="String(state ?? '') === '' ? 'is-selected' : ''"
                            class="jalen-tree-select__item jalen-tree-select__item--root"
                        >
                            <x-filament::icon icon="heroicon-o-home" class="jalen-tree-select__icon" />
                            <span class="jalen-tree-select__label">{{ $getPlaceholder() }}</span>
                        </button>
                    @endif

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
                                x-bind:aria-label="isExpanded(option.value) ? @js(__('Collapse')) : @js(__('Expand'))"
                                class="jalen-tree-select__chevron"
                            >
                                <x-filament::icon
                                    icon="heroicon-m-chevron-right"
                                    x-bind:class="isExpanded(option.value) ? 'is-open' : ''"
                                    class="jalen-tree-select__chevron-icon"
                                />
                            </button>

                            <span x-show="! option.hasChildren" aria-hidden="true" class="jalen-tree-select__chevron-spacer"></span>

                            <button
                                type="button"
                                x-on:click="choose(option)"
                                x-bind:disabled="option.disabled"
                                class="jalen-tree-select__pick"
                            >
                                <x-filament::icon icon="heroicon-o-folder" class="jalen-tree-select__icon" />
                                <span
                                    class="jalen-tree-select__label"
                                    x-text="option.label"
                                    x-bind:title="option.label"
                                ></span>
                                <x-filament::icon
                                    icon="heroicon-m-check"
                                    x-show="String(option.value) === String(state)"
                                    class="jalen-tree-select__check"
                                />
                            </button>
                        </div>
                    </template>

                    <div
                        x-show="visibleOptions.length === 0"
                        class="jalen-tree-select__empty"
                    >
                        <x-filament::icon icon="heroicon-o-magnifying-glass" class="jalen-tree-select__empty-icon" />
                        <span x-text="search === '' ? @js((string) $getNoOptionsMessage()) : @js((string) $getNoSearchResultsMessage())"></span>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-dynamic-component>
