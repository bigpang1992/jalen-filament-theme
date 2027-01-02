@php
    $groups = $getNodes();
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $isSearchable = $isSearchable();
    $searchPlaceholder = $getSearchPlaceholder();
    $defaultExpanded = $isDefaultExpanded();
    $autoSelectAncestors = $shouldAutoSelectAncestors();
    $showMeta = $shouldShowMeta();
    $hiddenToggleLabel = $getHiddenToggleLabel();
    $emptyMessage = $getEmptyMessage();
    $labels = [
        'selected' => __('jalen-filament-theme::foundation.tree_checkbox.selected'),
        'hiddenSelected' => __('jalen-filament-theme::foundation.tree_checkbox.hidden_selected'),
        'selectAll' => __('jalen-filament-theme::foundation.tree_checkbox.select_all'),
        'clearAll' => __('jalen-filament-theme::foundation.tree_checkbox.clear_all'),
        'expandAll' => __('jalen-filament-theme::foundation.tree_checkbox.expand_all'),
        'collapseAll' => __('jalen-filament-theme::foundation.tree_checkbox.collapse_all'),
        'hiddenMatches' => __('jalen-filament-theme::foundation.tree_checkbox.hidden_matches'),
        'noSearchResults' => __('jalen-filament-theme::foundation.tree_checkbox.no_search_results'),
    ];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field" class="jalen-tree-check-field">
    <div
        wire:ignore.self
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            groups: @js($groups),
            disabled: @js($isDisabled),
            autoSelectAncestors: @js($autoSelectAncestors),
            showMeta: @js($showMeta),
            search: '',
            showHidden: false,
            collapsedKeys: [],
            allNodes: [],
            nodeMap: {},

            init() {
                this.state = Array.isArray(this.state)
                    ? [...new Set(this.state.map(Number).filter((v) => ! Number.isNaN(v)))]
                    : []
                this.buildIndex()
                if (! @js($defaultExpanded)) {
                    this.collapsedKeys = this.allNodes.filter((n) => n.hasChildren).map((n) => n.key)
                }
            },

            buildIndex() {
                const flat = []
                const map = {}
                this.groups.forEach((g) => {
                    const rootNode = {
                        key: g.key, id: g.id !== null ? Number(g.id) : null, parentKey: null,
                        label: g.label, meta: g.meta, badge: g.badge, hidden: !! g.hidden,
                        selectable: !! g.selectable, depth: 0, ancestorKeys: [], ancestorIds: [],
                        childKeys: [], descendantKeys: [], search: g.search ?? '', hasChildren: g.items.length > 0,
                    }
                    flat.push(rootNode)
                    map[rootNode.key] = rootNode
                    const stack = [{ depth: -1, key: rootNode.key, id: rootNode.selectable ? rootNode.id : null }]
                    g.items.forEach((item) => {
                        const d = (item.depth ?? 0) + 1
                        while (stack.length > 1 && stack[stack.length - 1].depth >= d - 1) stack.pop()
                        const parent = stack[stack.length - 1]
                        const node = {
                            key: item.key, id: item.id !== null ? Number(item.id) : null, parentKey: parent.key,
                            label: item.label, meta: item.meta, badge: item.badge, hidden: !! item.hidden,
                            selectable: !! item.selectable, depth: d,
                            ancestorKeys: stack.map((s) => s.key),
                            ancestorIds: stack.map((s) => s.id).filter((x) => x !== null),
                            childKeys: [], descendantKeys: [], search: item.search ?? '', hasChildren: !! item.hasChildren,
                        }
                        flat.push(node)
                        map[node.key] = node
                        map[parent.key].childKeys.push(node.key)
                        stack.forEach((s) => map[s.key].descendantKeys.push(node.key))
                        stack.push({ depth: d - 1, key: node.key, id: node.selectable ? node.id : null })
                    })
                })
                this.allNodes = flat
                this.nodeMap = map
            },

            get selectedSet() { return new Set((this.state ?? []).map(Number)) },
            get needle() { return this.search.trim().toLocaleLowerCase() },
            get hasAnyHidden() { return this.allNodes.some((n) => n.hidden) },
            isLeaf(n, incH = this.showHidden) {
                if (! n.selectable || n.id === null) return false
                if (! incH && n.hidden) return false
                return ! n.descendantKeys.some((k) => (incH || ! this.nodeMap[k].hidden) && this.nodeMap[k].selectable)
            },
            leafNodes(incH = this.showHidden) { return this.allNodes.filter((n) => this.isLeaf(n, incH)) },
            get totalHiddenCount() { return this.allNodes.filter((n) => n.hidden && this.isLeaf(n, true)).length },
            get hiddenSelectedCount() {
                const s = this.selectedSet
                return this.allNodes.filter((n) => n.hidden && this.isLeaf(n, true) && s.has(n.id)).length
            },
            get totalSelectableCount() { return this.leafNodes().length },
            get selectedVisibleCount() {
                const s = this.selectedSet
                return this.leafNodes().filter((n) => s.has(n.id)).length
            },
            get hiddenMatchCount() {
                if (this.showHidden || this.needle === '') return 0
                return this.allNodes.filter((n) => n.hidden && n.search.includes(this.needle)).length
            },
            get matchingKeySet() {
                if (this.needle === '') return null
                const set = new Set()
                this.allNodes.forEach((n) => {
                    if (! this.showHidden && n.hidden) return
                    if (! n.search.includes(this.needle)) return
                    set.add(n.key)
                    n.ancestorKeys.forEach((k) => set.add(k))
                    if (n.depth === 0) n.descendantKeys.forEach((k) => { if (this.showHidden || ! this.nodeMap[k].hidden) set.add(k) })
                })
                return set
            },
            visibleChildren(parentKey, matchSet) {
                const keys = parentKey === null ? this.groups.map((g) => g.key) : this.nodeMap[parentKey].childKeys
                return keys.map((k) => this.nodeMap[k]).filter((n) => n && (this.showHidden || ! n.hidden) && (! matchSet || matchSet.has(n.key)))
            },
            get visibleRows() {
                const rows = [], matchSet = this.matchingKeySet
                const walk = (parentKey, guides) => {
                    const list = this.visibleChildren(parentKey, matchSet)
                    list.forEach((node, idx) => {
                        const isLast = idx === list.length - 1
                        const kids = this.visibleChildren(node.key, matchSet)
                        const expanded = this.needle !== '' || ! this.collapsedKeys.includes(node.key)
                        rows.push({ node, guides, isLast, hasVisibleChildren: kids.length > 0, expanded })
                        if (kids.length > 0 && expanded) walk(node.key, node.depth === 0 ? [] : [...guides, ! isLast])
                    })
                }
                walk(null, [])
                return rows
            },
            scopedLeafIds(node, incH = this.showHidden) {
                const leaves = node.descendantKeys.map((k) => this.nodeMap[k]).filter((c) => c && this.isLeaf(c, incH))
                if (leaves.length > 0) return leaves.map((c) => c.id)
                return node.selectable && node.id !== null && (incH || ! node.hidden) ? [node.id] : []
            },
            nodeStats(node) {
                const s = this.selectedSet, ids = this.scopedLeafIds(node)
                const selected = ids.filter((id) => s.has(id)).length
                const hiddenSelected = this.showHidden ? 0 : node.descendantKeys.map((k) => this.nodeMap[k]).filter((c) => c && c.hidden && this.isLeaf(c, true) && s.has(c.id)).length
                const direct = node.selectable && node.id !== null && s.has(node.id)
                const checked = ids.length > 0 ? selected === ids.length : direct
                const some = ids.length > 0 && ((selected > 0 && selected < ids.length) || (selected === 0 && direct))
                return { selected, total: ids.length, hiddenSelected, all: checked, some }
            },
            commit(s) { this.state = [...s].sort((a, b) => a - b) },
            syncAncestors(s, node) {
                if (! this.autoSelectAncestors) return
                for (let i = node.ancestorKeys.length - 1; i >= 0; i--) {
                    const anc = this.nodeMap[node.ancestorKeys[i]]
                    if (! anc || ! anc.selectable || anc.id === null) continue
                    const anyChild = anc.descendantKeys.some((k) => this.nodeMap[k]?.selectable && s.has(this.nodeMap[k].id))
                    anyChild ? s.add(anc.id) : s.delete(anc.id)
                }
            },
            toggleNode(node) {
                if (this.disabled) return
                const s = this.selectedSet, stats = this.nodeStats(node), ids = this.scopedLeafIds(node)
                if (stats.all) {
                    ids.forEach((id) => s.delete(id))
                    for (let i = node.descendantKeys.length - 1; i >= 0; i--) {
                        const c = this.nodeMap[node.descendantKeys[i]]
                        if (c?.selectable && c.id !== null && ! c.descendantKeys.some((k) => this.nodeMap[k]?.selectable && s.has(this.nodeMap[k].id))) s.delete(c.id)
                    }
                    if (node.selectable && node.id !== null && ! node.descendantKeys.some((k) => this.nodeMap[k]?.selectable && s.has(this.nodeMap[k].id))) s.delete(node.id)
                } else {
                    ids.forEach((id) => s.add(id))
                    if (this.autoSelectAncestors) {
                        if (node.selectable && node.id !== null) s.add(node.id)
                        node.descendantKeys.forEach((k) => { const c = this.nodeMap[k]; if (c?.selectable && c.id !== null && (this.showHidden || ! c.hidden) && c.childKeys.length > 0) s.add(c.id) })
                    }
                }
                this.syncAncestors(s, node)
                this.commit(s)
            },
            selectAll() {
                if (this.disabled) return
                const s = this.selectedSet
                this.leafNodes().forEach((n) => s.add(n.id))
                if (this.autoSelectAncestors) this.allNodes.forEach((n) => { if ((this.showHidden || ! n.hidden) && n.selectable && n.id !== null && this.scopedLeafIds(n).length > 0) s.add(n.id) })
                this.commit(s)
            },
            clearAll() {
                if (this.disabled) return
                if (this.showHidden) { this.state = []; return }
                const s = this.selectedSet
                this.leafNodes().forEach((n) => s.delete(n.id))
                for (let i = this.allNodes.length - 1; i >= 0; i--) {
                    const n = this.allNodes[i]
                    if (n.selectable && n.id !== null && ! n.descendantKeys.some((k) => this.nodeMap[k]?.selectable && s.has(this.nodeMap[k].id))) s.delete(n.id)
                }
                this.commit(s)
            },
            toggleExpand(k) { this.collapsedKeys = this.collapsedKeys.includes(k) ? this.collapsedKeys.filter((x) => x !== k) : [...this.collapsedKeys, k] },
            expandAll() { this.collapsedKeys = [] },
            collapseAll() { this.collapsedKeys = this.allNodes.filter((n) => n.hasChildren).map((n) => n.key) },
        }"
        class="jalen-tree-check"
        :class="{ 'is-disabled': disabled }"
        {{ $getExtraAttributeBag() }}
    >
        <div class="jalen-tree-check__toolbar">
            @if ($isSearchable)
                <div class="jalen-tree-check__search">
                    <x-filament::icon icon="heroicon-m-magnifying-glass" class="jalen-tree-check__search-icon" />
                    <input type="search" x-model.debounce.120ms="search" placeholder="{{ $searchPlaceholder }}" autocomplete="off" class="jalen-tree-check__search-input" />
                    <button type="button" x-show="search !== ''" x-cloak x-on:click="search = ''" class="jalen-tree-check__search-clear" aria-label="{{ $labels['clearAll'] }}">
                        <x-filament::icon icon="heroicon-m-x-mark" />
                    </button>
                </div>
            @endif
            <div class="jalen-tree-check__actions">
                <span class="jalen-tree-check__stat">
                    <span>{{ $labels['selected'] }}</span>
                    <strong x-text="`${selectedVisibleCount} / ${totalSelectableCount}`"></strong>
                    <template x-if="! showHidden && hiddenSelectedCount > 0">
                        <em class="jalen-tree-check__stat-hidden" x-text="`+${hiddenSelectedCount} {{ $labels['hiddenSelected'] }}`"></em>
                    </template>
                </span>
                <template x-if="hasAnyHidden">
                    <button type="button" x-on:click="showHidden = ! showHidden" :class="{ 'is-active': showHidden }" class="jalen-tree-check__btn jalen-tree-check__btn--toggle">
                        <span x-text="`${@js($hiddenToggleLabel)} (${totalHiddenCount})`"></span>
                    </button>
                </template>
                <button type="button" x-on:click="selectAll()" :disabled="disabled" class="jalen-tree-check__btn">{{ $labels['selectAll'] }}</button>
                <button type="button" x-on:click="clearAll()" :disabled="disabled" class="jalen-tree-check__btn">{{ $labels['clearAll'] }}</button>
                <span class="jalen-tree-check__divider" aria-hidden="true"></span>
                <button type="button" x-on:click="expandAll()" class="jalen-tree-check__btn">{{ $labels['expandAll'] }}</button>
                <button type="button" x-on:click="collapseAll()" class="jalen-tree-check__btn">{{ $labels['collapseAll'] }}</button>
            </div>
        </div>

        <template x-if="hiddenMatchCount > 0">
            <div class="jalen-tree-check__hint">
                <span x-text="`{{ $labels['hiddenMatches'] }}: ${hiddenMatchCount}`"></span>
                <button type="button" x-on:click="showHidden = true" class="jalen-tree-check__hint-link">{{ $hiddenToggleLabel }}</button>
            </div>
        </template>

        <div class="jalen-tree-check__panel" role="tree" x-show="visibleRows.length > 0">
            <template x-for="row in visibleRows" :key="row.node.key">
                <div
                    role="treeitem"
                    :aria-level="row.node.depth + 1"
                    :aria-expanded="row.hasVisibleChildren ? row.expanded : null"
                    class="jalen-tree-check__row"
                    :class="{
                        'is-root': row.node.depth === 0,
                        'is-parent': row.hasVisibleChildren,
                        'is-checked': nodeStats(row.node).all && ! row.hasVisibleChildren,
                        'is-all-parent': row.hasVisibleChildren && nodeStats(row.node).all && nodeStats(row.node).total > 0,
                        'is-partial': nodeStats(row.node).some,
                        'is-hidden-node': row.node.hidden,
                    }"
                >
                    <template x-for="(drawLine, gi) in row.guides" :key="gi">
                        <span class="jalen-tree-check__guide" :class="{ 'has-line': drawLine }" aria-hidden="true"></span>
                    </template>
                    <template x-if="row.node.depth > 0">
                        <span class="jalen-tree-check__connector" :class="{ 'is-last': row.isLast }" aria-hidden="true"></span>
                    </template>

                    <button
                        type="button"
                        x-show="row.hasVisibleChildren"
                        x-on:click.stop="toggleExpand(row.node.key)"
                        class="jalen-tree-check__chevron"
                        :aria-label="row.expanded ? @js($labels['collapseAll']) : @js($labels['expandAll'])"
                    >
                        <span class="jalen-tree-check__chevron-icon" :class="{ 'is-open': row.expanded }">
                            <x-filament::icon icon="heroicon-m-chevron-right" />
                        </span>
                    </button>
                    <span x-show="! row.hasVisibleChildren" class="jalen-tree-check__chevron-spacer" aria-hidden="true"></span>

                    <label class="jalen-tree-check__label">
                        <input
                            type="checkbox"
                            class="jalen-tree-check__box"
                            :checked="nodeStats(row.node).all"
                            :disabled="disabled || (! row.node.selectable && ! row.hasVisibleChildren)"
                            x-effect="$el.indeterminate = nodeStats(row.node).some"
                            x-on:change="toggleNode(row.node)"
                        />
                        <span class="jalen-tree-check__title" x-text="row.node.label"></span>
                        <template x-if="row.node.badge">
                            <span class="jalen-tree-check__badge" x-text="row.node.badge"></span>
                        </template>
                        <template x-if="showMeta && row.node.meta">
                            <code class="jalen-tree-check__meta" x-text="row.node.meta"></code>
                        </template>
                    </label>

                    <div class="jalen-tree-check__row-end">
                        <template x-if="! showHidden && nodeStats(row.node).hiddenSelected > 0">
                            <span class="jalen-tree-check__badge jalen-tree-check__badge--warn" x-text="`+${nodeStats(row.node).hiddenSelected}`"></span>
                        </template>
                        <template x-if="row.hasVisibleChildren && nodeStats(row.node).total > 0">
                            <span class="jalen-tree-check__count" :class="{ 'is-nonzero': nodeStats(row.node).selected > 0 }" x-text="`${nodeStats(row.node).selected}/${nodeStats(row.node).total}`"></span>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="visibleRows.length === 0" x-cloak class="jalen-tree-check__empty">
            <x-filament::icon icon="heroicon-o-magnifying-glass" class="jalen-tree-check__empty-icon" />
            <span x-text="needle === '' ? @js($emptyMessage) : @js($labels['noSearchResults'])"></span>
        </div>
    </div>
</x-dynamic-component>
