<?php

namespace Jalen\FilamentTheme\Foundation\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * 树表工具栏：去掉 filament-tree 默认负 margin（图标会叠在一起），换成更易辨认的图标。
 */
trait ConfiguresAdminTreeToolbar
{
    public function configureTreeExpandAllAction(Action $action): Action
    {
        return $action
            ->icon(Heroicon::OutlinedPlusCircle)
            ->tooltip('全部展开')
            ->extraAttributes([
                'style' => 'margin: 0;',
                'class' => 'jalen-tree-toolbar-btn',
            ], merge: true);
    }

    public function configureTreeCollapseAllAction(Action $action): Action
    {
        return $action
            ->icon(Heroicon::OutlinedMinusCircle)
            ->tooltip('全部收起')
            ->extraAttributes([
                'style' => 'margin: 0;',
                'class' => 'jalen-tree-toolbar-btn',
            ], merge: true);
    }

    public function configureTreeReorderAction(Action $action): Action
    {
        return $action
            ->icon(fn ($livewire): Heroicon => $livewire->isTreeReordering()
                ? Heroicon::OutlinedCheckCircle
                : Heroicon::OutlinedBars3BottomLeft)
            ->tooltip(fn ($livewire): string => $livewire->isTreeReordering() ? '完成排序' : '调整排序')
            ->extraAttributes([
                'style' => 'margin: 0;',
                'class' => 'jalen-tree-toolbar-btn',
            ], merge: true);
    }
}
