<?php

namespace Jalen\FilamentTheme;

use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Jalen\FilamentTheme\Support\HtmlSanitizer;

/**
 * Jalen 表单布局构建器：column / row / tab / block。
 *
 * - Column / Block：宽度按 12 栅格
 * - Row（JL-FORM-ROW）：对齐 Filament Fieldset + 响应式 Grid（见 schemas/layouts）
 * - 可与 ConfiguresAdminForm::adminForm 混用
 *
 * @example
 * JalenForm::make($schema)
 *     ->row([ TextInput::make('name'), TextInput::make('slug') ], '基本信息')
 *     ->block(4, '侧栏', [ ...fields ])
 *     ->toSchema();
 */
final class JalenForm
{
    private Schema $schema;

    /** @var list<array{type: string, width?: int, title?: string|null, columns?: int|array<string, int|null>|null, schema: array<int, mixed>}> */
    private array $parts = [];

    private function __construct(Schema $schema)
    {
        $this->schema = $schema;
    }

    public static function make(Schema $schema): self
    {
        return new self($schema);
    }

    /**
     * 多列布局：一列占 $width/12。
     *
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     */
    public function column(int $width, array|Closure $schema): self
    {
        $this->assertWidth($width);
        $this->parts[] = [
            'type' => FormLayout::Column->value,
            'width' => $width,
            'schema' => $this->resolve($schema),
        ];

        return $this;
    }

    /**
     * 多行布局（JL-FORM-ROW）：Filament Fieldset + 响应式 columns。
     *
     * - 有 $title → Fieldset（官方 layouts#fieldset；legend + 边框）
     * - 无标题多行 → Section 无头卡片包住多行 Grid（官方 sections 无头卡片）
     * - $columns 省略时按字段数自动 `['default'=>1,'md'=>n]`；传 int 表示 md+ 列数；
     *   传 array 则原样交给 columns()（可写 `@md` 容器查询断点）
     *
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     * @param  int|array<string, int|null>|null  $columns
     */
    public function row(array|Closure $schema, ?string $title = null, int|array|null $columns = null): self
    {
        $this->parts[] = [
            'type' => FormLayout::Row->value,
            'title' => $title,
            'columns' => $columns,
            'schema' => $this->resolve($schema),
        ];

        return $this;
    }

    /**
     * 选项卡：一页一 Tab。
     *
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     */
    public function tab(string $label, array|Closure $schema): self
    {
        $this->parts[] = [
            'type' => FormLayout::Tab->value,
            'title' => $label,
            'schema' => $this->resolve($schema),
        ];

        return $this;
    }

    /**
     * 分块布局：带标题的卡片，占 $width/12。
     *
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     */
    public function block(int $width, string $title, array|Closure $schema): self
    {
        $this->assertWidth($width);
        $this->parts[] = [
            'type' => FormLayout::Block->value,
            'width' => $width,
            'title' => $title,
            'schema' => $this->resolve($schema),
        ];

        return $this;
    }

    /**
     * 与菜单编辑页相同的 Fieldset 分区。默认桌面两列。
     *
     * @param  array<int, mixed>  $schema
     * @param  int|array<string, int|null>  $columns
     */
    public static function fieldset(string $title, array $schema, int|array $columns = 2): Fieldset
    {
        $resolved = is_int($columns)
            ? ['default' => 1, 'md' => $columns, 'lg' => $columns]
            : $columns;

        return Fieldset::make($title)
            ->columns($resolved)
            ->dense()
            ->gridContainer()
            ->columnSpanFull()
            ->extraAttributes(['class' => 'jalen-form-row-band'])
            ->schema($schema);
    }

    /**
     * @param  array<int, mixed>  $components
     */
    public static function schema(Schema $schema, array $components): Schema
    {
        return $schema
            ->columns(1)
            ->extraAttributes(['class' => 'jalen-form jalen-form--row'])
            ->components($components);
    }

    public function toSchema(): Schema
    {
        if ($this->parts === []) {
            throw new InvalidArgumentException('JalenForm 至少需要一个 column / row / tab / block / wizardStep。');
        }

        $types = array_unique(array_column($this->parts, 'type'));
        $layout = FormLayout::from($types[0]);

        // 同质 parts 合成一种布局；混用则按块纵向堆叠。
        $components = count($types) === 1
            ? $this->buildHomogeneous($layout)
            : $this->buildMixed();

        return JalenStyleTheme::applyFormLayout($this->schema, $layout, $components);
    }

    /**
     * @return array<int, mixed>
     */
    private function buildHomogeneous(FormLayout $layout): array
    {
        return match ($layout) {
            FormLayout::Column => [
                Grid::make(12)
                    ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--column'])
                    ->schema(array_map(
                        fn (array $part): Group => Group::make()
                            ->schema($part['schema'])
                            ->columnSpan($part['width'] ?? 12),
                        $this->parts,
                    )),
            ],
            FormLayout::Row => $this->buildRowComponents($this->parts),
            FormLayout::Tab => [
                Tabs::make('jalen_form_tabs')
                    ->persistTabInQueryString('jalen_tab')
                    ->contained(false)
                    ->extraAttributes(['class' => 'jalen-form-tabs'])
                    ->tabs(array_map(
                        fn (array $part): Tab => Tab::make((string) ($part['title'] ?? 'Tab'))
                            ->schema($part['schema']),
                        $this->parts,
                    )),
            ],
            FormLayout::Block => [
                Grid::make(12)
                    ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--block'])
                    ->schema(array_map(
                        fn (array $part): Section => Section::make((string) ($part['title'] ?? ''))
                            ->compact()
                            ->schema($part['schema'])
                            ->columnSpan($part['width'] ?? 12),
                        $this->parts,
                    )),
            ],
            FormLayout::Wizard => [
                FormWizard::make(array_map(
                    fn (array $part) => FormWizard::step(
                        (string) ($part['title'] ?? '步骤'),
                        $part['schema'],
                    ),
                    $this->parts,
                )),
            ],
        };
    }

    /**
     * 分步表单：每调用一次追加一步。
     *
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     */
    public function wizardStep(string $label, array|Closure $schema): self
    {
        $this->parts[] = [
            'type' => FormLayout::Wizard->value,
            'title' => $label,
            'schema' => $this->resolve($schema),
        ];

        return $this;
    }

    /**
     * @return array<int, mixed>
     */
    private function buildMixed(): array
    {
        $out = [];

        foreach ($this->parts as $part) {
            $type = FormLayout::from($part['type']);
            $out[] = match ($type) {
                FormLayout::Column => Group::make()
                    ->schema($part['schema'])
                    ->columnSpan($part['width'] ?? 12)
                    ->extraAttributes(['class' => 'jalen-form-part jalen-form-part--column']),
                FormLayout::Row => $this->buildRowBand($part),
                FormLayout::Tab => Tabs::make('jalen_form_tab_'.count($out))
                    ->tabs([
                        Tab::make((string) ($part['title'] ?? 'Tab'))->schema($part['schema']),
                    ]),
                FormLayout::Block => Section::make((string) ($part['title'] ?? ''))
                    ->compact()
                    ->schema($part['schema'])
                    ->columnSpan($part['width'] ?? 12)
                    ->extraAttributes(['class' => 'jalen-form-part jalen-form-part--block']),
                FormLayout::Wizard => FormWizard::step(
                    (string) ($part['title'] ?? '步骤'),
                    $part['schema'],
                ),
            };
        }

        return [
            Grid::make(12)
                ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--mixed'])
                ->schema($out),
        ];
    }

    /**
     * @param  list<array{type: string, width?: int, title?: string|null, columns?: int|array<string, int|null>|null, schema: array<int, mixed>}>  $parts
     * @return array<int, mixed>
     */
    private function buildRowComponents(array $parts): array
    {
        $hasTitles = false;

        foreach ($parts as $part) {
            if (filled($part['title'] ?? null)) {
                $hasTitles = true;
                break;
            }
        }

        if ($hasTitles) {
            return array_map(
                fn (array $part): Component => $this->buildRowBand($part),
                $parts,
            );
        }

        // 无标题：一张无头 Section 卡片（官方 sections 无头用法）+ 行内 Grid
        return [
            Section::make()
                ->compact()
                ->extraAttributes(['class' => 'jalen-form-row-shell'])
                ->schema(array_map(
                    fn (array $part): Grid => $this->buildRowGrid(
                        $part['schema'],
                        $part['columns'] ?? null,
                    ),
                    $parts,
                )),
        ];
    }

    /**
     * @param  array{type?: string, width?: int, title?: string|null, columns?: int|array<string, int|null>|null, schema: array<int, mixed>}  $part
     */
    private function buildRowBand(array $part): Component
    {
        $title = trim((string) ($part['title'] ?? ''));
        $columns = $this->resolveRowColumns($part['columns'] ?? null, $part['schema']);

        if ($title !== '') {
            // 官方 Fieldset：legend + 边框；columns / dense / gridContainer 见 layouts 文档
            return Fieldset::make($title)
                ->columns($columns)
                ->dense()
                ->gridContainer()
                ->columnSpanFull()
                ->extraAttributes(['class' => 'jalen-form-row-band'])
                ->schema($part['schema']);
        }

        return Section::make()
            ->compact()
            ->columnSpanFull()
            ->extraAttributes(['class' => 'jalen-form-row-band jalen-form-row-band--plain'])
            ->schema([
                $this->buildRowGrid($part['schema'], $part['columns'] ?? null),
            ]);
    }

    /**
     * @param  array<int, mixed>  $schema
     * @param  int|array<string, int|null>|null  $columns
     */
    private function buildRowGrid(array $schema, int|array|null $columns = null): Grid
    {
        return Grid::make()
            ->columns($this->resolveRowColumns($columns, $schema))
            ->dense()
            ->gridContainer()
            ->extraAttributes(['class' => 'jalen-form-grid jalen-form-grid--row'])
            ->schema($schema);
    }

    /**
     * 只读富文本安全预览：避免把 HTML 正文放进只读 Textarea 直接暴露标签代码。
     * 含 HTML 标签时经 HtmlSanitizer::clean() 清洗，纯文本走 nl2br(e())。
     */
    public static function htmlPreview(string $field, string $label, ?Closure $stateUsing = null): SchemaView
    {
        return SchemaView::make('jalen-filament-theme::components.html-preview')
            ->viewData(function (?Model $record) use ($field, $label, $stateUsing): array {
                $raw = $stateUsing instanceof Closure
                    ? (string) ($stateUsing($record) ?? '')
                    : (string) ($record?->{$field} ?? '');
                $html = $raw === ''
                    ? ''
                    : (str_contains($raw, '<') ? HtmlSanitizer::clean($raw) : nl2br(e($raw)));

                return [
                    'label' => $label,
                    'html' => $html,
                ];
            })
            ->columnSpanFull();
    }

    /**
     * 行栅格列数：默认移动端 1 列，md+ 按字段数均分（对齐 Filament 响应式 columns 约定）。
     *
     * @param  int|array<string, int|null>|null  $columns
     * @param  array<int, mixed>  $schema
     * @return int|array<string, int|null>
     */
    private function resolveRowColumns(int|array|null $columns, array $schema): int|array
    {
        if (is_array($columns)) {
            return $columns;
        }

        $count = $columns ?? max(1, min(12, count($schema)));

        return [
            'default' => 1,
            'md' => $count,
        ];
    }

    /**
     * @param  array<int, mixed>|Closure():array<int, mixed>  $schema
     * @return array<int, mixed>
     */
    private function resolve(array|Closure $schema): array
    {
        $resolved = $schema instanceof Closure ? $schema() : $schema;

        if (! is_array($resolved)) {
            throw new InvalidArgumentException('JalenForm schema 回调必须返回数组。');
        }

        return array_values($resolved);
    }

    private function assertWidth(int $width): void
    {
        if ($width < 1 || $width > 12) {
            throw new InvalidArgumentException('JalenForm 宽度必须在 1–12 之间。');
        }
    }
}
