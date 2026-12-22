<?php

namespace App\Support;

use Jalen\FilamentTheme\VisualEdit\VisualEdit;

/** 前台可视化编辑埋点。未开启时不输出属性。 */
final class FrontVisualEdit
{
    public const PERMISSION = 'settings.manage';

    public static function on(): bool
    {
        return VisualEdit::enabled(self::PERMISSION);
    }

    public static function attrs(string $path, string $label): string
    {
        if (! self::on()) {
            return '';
        }

        return ' data-ve-edit="'.e($path).'" data-ve-label="'.e($label).'"';
    }
}
