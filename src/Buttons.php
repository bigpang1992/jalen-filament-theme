<?php

namespace Jalen\FilamentTheme;

use Filament\Actions\Action;
use Filament\Support\Enums\Size;

/**
 * Jalen 按钮契约（主题级真源）。
 *
 * 可打包复用：所有 Action 外观经此入口统一 Size / 角色 / CSS 壳。
 * 业务页不要再散写 ->color()->outlined()->size()。
 *
 * @see ComponentCatalog::BTN_PRIMARY 等
 * @see FormActions 表单底栏编排
 */
final class Buttons
{
    /** 面板默认按钮尺寸（Filament Medium ≈ Dcat 默认高度） */
    public const SIZE = Size::Medium;

    /** 全局按钮壳 class；CSS 真源见 jalen-style.css「Jalen Button Spec」 */
    public const CSS_CLASS = 'jalen-btn';

    /**
     * 按角色套用统一规范。
     *
     * @template T of Action
     *
     * @param  T  $action
     * @return T
     */
    public static function apply(Action $action, ButtonRole $role): Action
    {
        $classes = self::CSS_CLASS.' '.self::CSS_CLASS.'--'.$role->value;

        $action
            ->button()
            ->size(self::SIZE)
            ->extraAttributes(['class' => $classes], merge: true);

        return match ($role) {
            ButtonRole::Primary => $action->color('primary'),
            // Secondary = 灰底实心（与目录 JL-BTN-SECONDARY / jalen-ui-btn--secondary 一致）
            ButtonRole::Secondary => $action->color('gray'),
            ButtonRole::Warning => $action->color('warning'),
            ButtonRole::Danger => $action->color('danger'),
            ButtonRole::DangerOutline => $action->color('danger')->outlined(),
            ButtonRole::Success => $action->color('success'),
            ButtonRole::Outline => $action->color('gray')->outlined(),
            ButtonRole::Icon => $action->color('gray')->iconButton()->size(Size::Small),
        };
    }

    /** @template T of Action @param T $action @return T */
    public static function primary(Action $action): Action
    {
        return self::apply($action, ButtonRole::Primary);
    }

    /** @template T of Action @param T $action @return T */
    public static function secondary(Action $action): Action
    {
        return self::apply($action, ButtonRole::Secondary);
    }

    /**
     * @template T of Action
     *
     * @param  T  $action
     * @return T
     */
    public static function danger(Action $action, bool $outlined = false): Action
    {
        return self::apply(
            $action,
            $outlined ? ButtonRole::DangerOutline : ButtonRole::Danger,
        );
    }

    /** @template T of Action @param T $action @return T */
    public static function warning(Action $action): Action
    {
        return self::apply($action, ButtonRole::Warning);
    }

    /** @template T of Action @param T $action @return T */
    public static function success(Action $action): Action
    {
        return self::apply($action, ButtonRole::Success);
    }

    /** @template T of Action @param T $action @return T */
    public static function outline(Action $action): Action
    {
        return self::apply($action, ButtonRole::Outline);
    }

    /** @template T of Action @param T $action @return T */
    public static function icon(Action $action): Action
    {
        return self::apply($action, ButtonRole::Icon);
    }
}
