<?php

namespace Jalen\FilamentTheme;

use Filament\Forms\Components\MarkdownEditor;

/**
 * Jalen Style Markdown 编辑器（JL-FIELD-MARKDOWN）：对齐 Dcat Markdown 组件皮。
 *
 * @see ComponentCatalog::FIELD_MARKDOWN
 */
final class MarkdownField
{
    public const CSS_CLASS = 'jalen-markdown-field';

    public static function make(string $name, ?string $label = null): MarkdownEditor
    {
        $field = MarkdownEditor::make($name)
            ->toolbarButtons([
                'bold',
                'italic',
                'strike',
                'link',
                'heading',
                'bulletList',
                'orderedList',
                'blockquote',
                'codeBlock',
                'table',
                'undo',
                'redo',
            ])
            ->extraAttributes([
                'class' => self::CSS_CLASS,
            ]);

        if ($label !== null) {
            $field->label($label);
        }

        return $field;
    }

    /**
     * 给已有 MarkdownEditor 套 Jalen 皮。
     */
    public static function style(MarkdownEditor $editor): MarkdownEditor
    {
        return $editor->extraAttributes([
            'class' => self::CSS_CLASS,
        ], merge: true);
    }
}
