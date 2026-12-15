<?php

namespace Jalen\FilamentTheme;

/**
 * Jalen 主题表格过滤器显示模式（对齐常见后台 panel / rightSide 语义）。
 *
 * - Panel：工具栏下拉面板（FiltersLayout::Dropdown）
 * - RightSide：右侧滑出抽屉（FiltersLayout::Modal + slideOver）
 */
enum TableFiltersDisplay: string
{
    case Panel = 'panel';

    case RightSide = 'rightSide';
}
