<?php

namespace Jalen\FilamentTheme\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;

/**
 * 列表操作列统一收成三点下拉，避免各 Resource 平铺编辑/删除链接。
 */
class JalenTable extends Table
{
    public function getRecordActions(): array
    {
        $actions = parent::getRecordActions();

        if ($actions === []) {
            return [];
        }

        $flat = $this->flattenRecordActions($actions);

        if ($flat === []) {
            return [];
        }

        $placement = in_array($this->getRecordActionsPosition(), [
            RecordActionsPosition::BeforeCells,
            RecordActionsPosition::BeforeColumns,
        ], true) ? 'bottom-start' : 'bottom-end';

        $group = ActionGroup::make($flat)
            ->icon(Heroicon::EllipsisVertical)
            ->iconButton()
            ->tooltip(__('jalen-filament-theme::theme.table_actions'))
            ->dropdownPlacement($placement)
            ->dropdownTeleport(true);

        $group->table($this);

        return [$group];
    }

    /**
     * @param  array<int, Action|ActionGroup>  $actions
     * @return array<int, Action|ActionGroup>
     */
    private function flattenRecordActions(array $actions): array
    {
        $flat = [];

        foreach ($actions as $action) {
            if ($action instanceof ActionGroup) {
                foreach ($this->flattenRecordActions($action->getActions()) as $inner) {
                    $flat[] = $inner;
                }

                continue;
            }

            $flat[] = $action;
        }

        return $flat;
    }
}
