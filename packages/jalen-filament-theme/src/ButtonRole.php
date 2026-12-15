<?php

namespace Jalen\FilamentTheme;

/**
 * Jalen 按钮角色（JL-BTN-*）。
 *
 * 与 ComponentCatalog 一一对应；业务页只允许通过 Buttons::apply / 快捷方法选角色，
 * 禁止在 Resource/Page 里手写 color/outlined/size 拼装。
 */
enum ButtonRole: string
{
    /** JL-BTN-PRIMARY：实心主色，保存/提交/新增 */
    case Primary = 'primary';

    /** JL-BTN-SECONDARY：灰底实心，取消等次要（有底色，非描边） */
    case Secondary = 'secondary';

    /** JL-BTN-WARNING：实心警示 */
    case Warning = 'warning';

    /** JL-BTN-DANGER：实心危险（删除等破坏操作） */
    case Danger = 'danger';

    /** 危险描边：需要弱化时用；默认底栏走实心 Danger */
    case DangerOutline = 'danger-outline';

    /** JL-BTN-SUCCESS：实心成功 */
    case Success = 'success';

    /** JL-BTN-OUTLINE：中性线框（工具栏刷新/导出等） */
    case Outline = 'outline';

    /** JL-BTN-ICON：图标按钮（行内编辑/删除） */
    case Icon = 'icon';

    public function catalogId(): string
    {
        return match ($this) {
            self::Primary => ComponentCatalog::BTN_PRIMARY,
            self::Secondary => ComponentCatalog::BTN_SECONDARY,
            self::Warning => ComponentCatalog::BTN_WARNING,
            self::Danger, self::DangerOutline => ComponentCatalog::BTN_DANGER,
            self::Success => ComponentCatalog::BTN_SUCCESS,
            self::Outline => ComponentCatalog::BTN_OUTLINE,
            self::Icon => ComponentCatalog::BTN_ICON,
        };
    }
}
