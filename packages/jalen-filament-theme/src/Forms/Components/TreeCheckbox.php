<?php

declare(strict_types=1);

namespace Jalen\FilamentTheme\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;

/**
 * 树形多选组件：卡片分组网格 + 三态父子联动 + 搜索/折叠/隐藏项开关。
 *
 * 适用于角色权限分配、角色菜单分配等层级多选场景；
 * 样式位于 jalen-form-pickers.css（SoftCompact / native / Dcat 全主题注入）。
 */
final class TreeCheckbox extends Field
{
    protected string $view = 'jalen-filament-theme::forms.components.tree-checkbox';

    /** @var array<int, array<string, mixed>>|Closure */
    protected array|Closure $nodes = [];

    protected bool|Closure $searchable = true;

    protected string|Closure|null $searchPlaceholder = null;

    protected bool|Closure $defaultExpanded = true;

    protected bool|Closure $autoSelectAncestors = false;

    protected bool|Closure $showMeta = true;

    protected int|Closure $itemColumns = 1;

    protected string|Closure $hiddenToggleLabel = '';

    protected string|Closure $emptyMessage = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        $this->afterStateHydrated(static function (self $component, mixed $state): void {
            $component->state(self::normalizeIds($state));
        });

        $this->dehydrateStateUsing(static fn (mixed $state): array => self::normalizeIds($state));
    }

    /**
     * @param  array<int, array<string, mixed>>|Closure  $nodes
     */
    public function nodes(array|Closure $nodes): static
    {
        $this->nodes = $nodes;

        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getNodes(): array
    {
        $raw = $this->evaluate($this->nodes);

        if (! is_array($raw)) {
            return [];
        }

        return $this->normalizeNodes($raw);
    }

    public function searchable(bool|Closure $condition = true): static
    {
        $this->searchable = $condition;

        return $this;
    }

    public function isSearchable(): bool
    {
        return (bool) $this->evaluate($this->searchable);
    }

    public function searchPlaceholder(string|Closure|null $placeholder): static
    {
        $this->searchPlaceholder = $placeholder;

        return $this;
    }

    public function getSearchPlaceholder(): string
    {
        $value = $this->evaluate($this->searchPlaceholder);

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return __('jalen-filament-theme::foundation.tree_checkbox.search_placeholder');
    }

    public function defaultExpanded(bool|Closure $condition = true): static
    {
        $this->defaultExpanded = $condition;

        return $this;
    }

    public function isDefaultExpanded(): bool
    {
        return (bool) $this->evaluate($this->defaultExpanded);
    }

    /**
     * 勾选子节点时是否同步勾选可选择的祖先节点（如菜单父分组）。
     */
    public function autoSelectAncestors(bool|Closure $condition = true): static
    {
        $this->autoSelectAncestors = $condition;

        return $this;
    }

    public function shouldAutoSelectAncestors(): bool
    {
        return (bool) $this->evaluate($this->autoSelectAncestors);
    }

    public function showMeta(bool|Closure $condition = true): static
    {
        $this->showMeta = $condition;

        return $this;
    }

    public function shouldShowMeta(): bool
    {
        return (bool) $this->evaluate($this->showMeta);
    }

    public function itemColumns(int|Closure $columns): static
    {
        $this->itemColumns = $columns;

        return $this;
    }

    public function getItemColumns(): int
    {
        return max(1, min(3, (int) $this->evaluate($this->itemColumns)));
    }

    public function hiddenToggleLabel(string|Closure $label): static
    {
        $this->hiddenToggleLabel = $label;

        return $this;
    }

    public function getHiddenToggleLabel(): string
    {
        $value = $this->evaluate($this->hiddenToggleLabel);

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return __('jalen-filament-theme::foundation.tree_checkbox.show_hidden');
    }

    public function emptyMessage(string|Closure $message): static
    {
        $this->emptyMessage = $message;

        return $this;
    }

    public function getEmptyMessage(): string
    {
        $value = $this->evaluate($this->emptyMessage);

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return __('jalen-filament-theme::foundation.tree_checkbox.empty');
    }

    /**
     * @return list<int>
     */
    public static function normalizeIds(mixed $state): array
    {
        if (! is_array($state)) {
            return [];
        }

        $ids = [];

        foreach ($state as $item) {
            if ($item === null || $item === '' || ! is_numeric($item)) {
                continue;
            }

            $ids[] = (int) $item;
        }

        return array_values(array_unique($ids));
    }

    /**
     * 将树节点规范化为统一的分组结构（每个顶级分组携带扁平化子节点数组，方便前端渲染任意层级）。
     *
     * @param  array<int, mixed>  $nodes
     * @return list<array<string, mixed>>
     */
    private function normalizeNodes(array $nodes): array
    {
        $groups = [];

        foreach ($nodes as $index => $node) {
            if (! is_array($node)) {
                continue;
            }

            $id = isset($node['id']) && is_numeric($node['id']) ? (int) $node['id'] : null;
            $key = (string) ($node['key'] ?? ($id !== null ? 'node:'.$id : 'group:'.$index));
            $label = (string) ($node['label'] ?? '');
            $meta = isset($node['meta']) && $node['meta'] !== '' ? (string) $node['meta'] : null;
            $badge = isset($node['badge']) && $node['badge'] !== '' ? (string) $node['badge'] : null;
            $hidden = (bool) ($node['hidden'] ?? false);
            $selectable = array_key_exists('selectable', $node) ? (bool) $node['selectable'] : ($id !== null);
            $children = is_array($node['children'] ?? null) ? $node['children'] : [];

            $ancestorIds = $selectable && $id !== null ? [$id] : [];
            $flatItems = $this->flattenChildren($children, 0, $ancestorIds, $hidden);

            $groups[] = [
                'key' => $key,
                'id' => $id,
                'label' => $label,
                'meta' => $meta,
                'badge' => $badge,
                'hidden' => $hidden,
                'selectable' => $selectable && $id !== null,
                'search' => mb_strtolower(trim($label.' '.($meta ?? ''))),
                'items' => $flatItems,
            ];
        }

        return $groups;
    }

    /**
     * @param  array<int, mixed>  $children
     * @param  list<int>  $ancestorIds
     * @return list<array<string, mixed>>
     */
    private function flattenChildren(array $children, int $depth, array $ancestorIds, bool $parentHidden): array
    {
        $flat = [];

        foreach ($children as $index => $child) {
            if (! is_array($child)) {
                continue;
            }

            $id = isset($child['id']) && is_numeric($child['id']) ? (int) $child['id'] : null;
            $key = (string) ($child['key'] ?? ($id !== null ? 'node:'.$id : 'item:'.$depth.':'.$index));
            $label = (string) ($child['label'] ?? '');
            $meta = isset($child['meta']) && $child['meta'] !== '' ? (string) $child['meta'] : null;
            $badge = isset($child['badge']) && $child['badge'] !== '' ? (string) $child['badge'] : null;
            $hidden = $parentHidden || (bool) ($child['hidden'] ?? false);
            $selectable = array_key_exists('selectable', $child) ? (bool) $child['selectable'] : ($id !== null);
            $subChildren = is_array($child['children'] ?? null) ? $child['children'] : [];

            $flat[] = [
                'key' => $key,
                'id' => $id,
                'label' => $label,
                'meta' => $meta,
                'badge' => $badge,
                'hidden' => $hidden,
                'selectable' => $selectable && $id !== null,
                'depth' => $depth,
                'hasChildren' => $subChildren !== [],
                'ancestorIds' => $ancestorIds,
                'search' => mb_strtolower(trim($label.' '.($meta ?? ''))),
            ];

            if ($subChildren !== []) {
                $nextAncestors = $selectable && $id !== null ? [...$ancestorIds, $id] : $ancestorIds;
                $flat = array_merge($flat, $this->flattenChildren($subChildren, $depth + 1, $nextAncestors, $hidden));
            }
        }

        return $flat;
    }
}
