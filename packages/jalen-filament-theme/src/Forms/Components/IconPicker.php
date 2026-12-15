<?php

namespace Jalen\FilamentTheme\Forms\Components;

use Filament\Forms\Components\Concerns\CanBeLengthConstrained;
use Filament\Forms\Components\Concerns\HasPlaceholder;
use Filament\Forms\Components\Contracts\CanBeLengthConstrained as CanBeLengthConstrainedContract;
use Filament\Forms\Components\Field;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;

use function Filament\Support\generate_icon_html;

/**
 * 可视化图标选择器：对齐 Dcat Admin `$form->icon()`（fontawesome-iconpicker）。
 * 本栈侧栏用 Heroicon outlined，入库值为 `heroicon-o-*`。
 */
class IconPicker extends Field implements CanBeLengthConstrainedContract
{
    use CanBeLengthConstrained;
    use HasPlaceholder;

    protected string $view = 'jalen-filament-theme::jalen.fields.icon-picker';

    /**
     * @var list<array{id: string, label: string, svg: string}>|null
     */
    protected static ?array $outlinedCatalog = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeholder('搜索或选择图标…');
    }

    /**
     * @return list<array{id: string, label: string, svg: string}>
     */
    public function getIcons(): array
    {
        if (self::$outlinedCatalog !== null) {
            return self::$outlinedCatalog;
        }

        $catalog = [];

        foreach (Heroicon::cases() as $case) {
            if (! str_starts_with($case->value, 'o-')) {
                continue;
            }

            $id = 'heroicon-'.$case->value;
            $label = substr($case->value, 2);
            $html = generate_icon_html($id, size: IconSize::Medium);

            $catalog[] = [
                'id' => $id,
                'label' => $label,
                'svg' => $html?->toHtml() ?? '',
            ];
        }

        return self::$outlinedCatalog = $catalog;
    }

    /**
     * Alpine 预览用：id → svg。
     *
     * @return array<string, string>
     */
    public function getIconSvgMap(): array
    {
        $map = [];

        foreach ($this->getIcons() as $icon) {
            $map[$icon['id']] = $icon['svg'];
        }

        return $map;
    }
}
