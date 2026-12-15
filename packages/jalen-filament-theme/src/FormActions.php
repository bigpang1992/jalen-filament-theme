<?php

namespace Jalen\FilamentTheme;

use Filament\Actions\Action;

/**
 * Jalen 表单底栏动作编排（依赖 Buttons 契约）。
 *
 * 三颗都有底色，只靠色相区分角色：
 * - Edit：[危险实心靠左] … [灰底取消] [主色保存]
 * - Create：[灰底取消] [主色保存]
 * - 主色实心只允许一颗（primary）
 */
final class FormActions
{
    /** 危险槽位 class：CSS 用它做 margin-inline-end:auto，不改按钮外观 */
    public const DANGER_SLOT_CLASS = 'jalen-form-actions__danger';

    /**
     * 编辑页底栏：删除（实心危险）+ 取消（灰底）+ 保存（主色）。
     *
     * @return list<Action>
     */
    public static function edit(Action $delete, Action $cancel, Action $save): array
    {
        return [
            Buttons::danger($delete)
                ->extraAttributes(['class' => self::DANGER_SLOT_CLASS], merge: true),
            Buttons::secondary($cancel),
            Buttons::primary($save),
        ];
    }

    /**
     * 新建页底栏：取消 + 保存（文案与 Filament zh_CN create-record 一致）。
     *
     * @return list<Action>
     */
    public static function create(Action $cancel, Action $create): array
    {
        return [
            Buttons::secondary($cancel),
            Buttons::primary($create),
        ];
    }
}
