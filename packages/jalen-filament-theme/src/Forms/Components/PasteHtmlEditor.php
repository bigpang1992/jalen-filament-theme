<?php

namespace Jalen\FilamentTheme\Forms\Components;

use Filament\Forms\Components\Field;
use Jalen\FilamentTheme\Support\HtmlSanitizer;

/**
 * 粘贴友好的 HTML 编辑器（非 TipTap）。
 *
 * 直接写入剪贴板 text/html，尽量保留表格/字号/颜色等；
 * dehydrate 时走 HtmlSanitizer 白名单，防存储型 XSS。
 */
class PasteHtmlEditor extends Field
{
    protected string $view = 'jalen-filament-theme::forms.components.paste-html-editor';

    protected function setUp(): void
    {
        parent::setUp();

        $this->dehydrateStateUsing(static function (mixed $state): ?string {
            if (! is_string($state)) {
                return null;
            }

            $html = trim($state);
            if ($html === '' || trim(strip_tags($html)) === '') {
                return null;
            }

            $clean = HtmlSanitizer::clean($html);

            return $clean === '' ? null : $clean;
        });
    }
}
