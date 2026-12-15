<?php

namespace Jalen\FilamentTheme;

use Filament\Forms\Components\TagsInput;

/**
 * Jalen Style 标签输入（JL-FIELD-TAGS）：对齐 Dcat `$form->tags()`。
 * 默认逗号分隔入库，适配 seo_keywords 等字符串列。
 *
 * @see ComponentCatalog::FIELD_TAGS
 */
final class TagsField
{
    public const CSS_CLASS = 'jalen-tags-field';

    public static function make(string $name, ?string $label = null, string $separator = ','): TagsInput
    {
        $field = TagsInput::make($name)
            ->separator($separator)
            ->splitKeys(['Tab', 'Enter', ','])
            ->reorderable()
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);

        if ($label !== null) {
            $field->label($label);
        }

        return $field;
    }

    /**
     * SEO 关键词：逗号串 ↔ 标签，总长仍受库字段 255 约束。
     */
    public static function seoKeywords(string $name = 'seo_keywords', ?string $label = null): TagsInput
    {
        return self::make($name, $label ?? 'SEO 关键词')
            ->placeholder('输入后回车添加')
            ->helperText('逗号或回车添加；保存为逗号分隔字符串');
    }
}
