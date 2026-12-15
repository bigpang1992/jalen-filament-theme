<?php

namespace Jalen\FilamentTheme\Forms\Components;

use Alareqi\FilamentTree\Forms\Components\TreeSelect as BaseTreeSelect;

/**
 * 父级菜单等树选：用本仓 Blade（teleport + fixed），避开 vendor 视图依赖未打包 Tailwind。
 */
class TreeSelect extends BaseTreeSelect
{
    protected string $view = 'jalen-filament-theme::forms.components.tree-select';
}
