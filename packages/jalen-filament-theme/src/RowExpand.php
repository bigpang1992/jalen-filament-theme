<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jalen Style 行展开/详情预览（JL-TABLE-EXPAND）：对齐 Dcat expand / modal 列。
 *
 * @see https://learnku.com/docs/dcat-admin/2.x/display-and-extension-of-columns/8091
 * @see ComponentCatalog::TABLE_EXPAND
 */
final class RowExpand
{
    public const CSS_CLASS = 'jalen-row-expand';

    /**
     * 行内「详情」按钮 → 弹窗预览。
     *
     * @param  Closure(Model): Htmlable|string|null  $content
     */
    public static function modal(
        string $label = '详情',
        ?Closure $content = null,
        string $heading = '详情',
        string $name = 'jalenExpand',
    ): Action {
        return Buttons::outline(
            Action::make($name)
                ->label($label)
                ->icon(Heroicon::OutlinedEye)
                ->modalHeading($heading)
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('关闭')
                ->modalWidth('3xl')
                ->extraAttributes([
                    'class' => 'jalen-toolbar-btn '.self::CSS_CLASS,
                ], merge: true)
                ->modalContent(function (Model $record) use ($content): Htmlable|string {
                    if ($content instanceof Closure) {
                        return $content($record) ?? '';
                    }

                    return view('jalen-filament-theme::jalen.row-expand', [
                        'record' => $record,
                        'body' => null,
                    ]);
                })
        );
    }

    /**
     * 便捷：把 HTML/纯文本包进统一卡片。
     */
    public static function html(string $html): Htmlable
    {
        return new class($html) implements Htmlable
        {
            public function __construct(private string $html) {}

            public function toHtml(): string
            {
                return '<div class="jalen-row-expand__body prose prose-sm max-w-none">'
                    .$this->html
                    .'</div>';
            }
        };
    }
}
