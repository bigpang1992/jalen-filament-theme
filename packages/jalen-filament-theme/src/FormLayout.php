<?php

namespace Jalen\FilamentTheme;

/**
 * Jalen 主题表单布局（column / row / tab / block）。
 *
 * - Column：多列并排（栅格 12）
 * - Row：Filament Fieldset + 响应式 columns 横排字段
 * - Tab：选项卡分隔长表单
 * - Block：分块卡片（可并排占宽）
 */
enum FormLayout: string
{
    case Column = 'column';

    case Row = 'row';

    case Tab = 'tab';

    case Block = 'block';

    /** Dcat 分步表单；由 FormWizard / CreateRecord HasWizard 使用，不经 JalenForm 混排。 */
    case Wizard = 'wizard';
}
