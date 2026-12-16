<?php

namespace Jalen\FilamentTheme\Foundation\Livewire;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Jalen\FilamentTheme\FormWizard;
use Jalen\FilamentTheme\IconPicker;
use Jalen\FilamentTheme\ListboxField;
use Jalen\FilamentTheme\MarkdownField;
use Jalen\FilamentTheme\TagsField;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * 组件库：用真实 Filament Schema 展示 Soft+Compact 下的表单控件与分区。
 */
final class CatalogSchemaDemo extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    #[Locked]
    public string $demo = 'field-input';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->defaultState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->components())
            ->statePath('data');
    }

    public function render(): View
    {
        return view('jalen-filament-theme::foundation.livewire.catalog-schema-demo');
    }

    /** @return array<string, mixed> */
    private function defaultState(): array
    {
        return match ($this->demo) {
            'field-input' => ['title' => '劳力士潜航者'],
            'field-textarea' => ['body' => "Soft+Compact 主题下的多行文本。\n暖灰底、大圆角、胶囊控件。"],
            'field-select' => ['brand' => 'rolex'],
            'field-toggle' => ['published' => true],
            'field-checkbox' => ['features' => ['water', 'chrono']],
            'field-tags' => ['tags' => ['Soft', 'Compact']],
            'field-icon' => ['icon' => 'heroicon-o-squares-plus'],
            'field-listbox' => ['roles' => ['editor']],
            'field-markdown' => ['markdown' => "## Soft+Compact\n\n用 **Markdown** 写说明。"],
            'form-block', 'form-column', 'form-row', 'form-tab', 'form-wizard' => [
                'name' => '示例商品',
                'sku' => 'SKU-1001',
                'price' => '1280',
                'note' => '',
                'status' => 'draft',
            ],
            default => [],
        };
    }

    /** @return list<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field> */
    private function components(): array
    {
        return match ($this->demo) {
            'field-input' => [
                TextInput::make('title')->label('标题')->placeholder('请输入标题'),
            ],
            'field-textarea' => [
                Textarea::make('body')->label('描述')->rows(3),
            ],
            'field-select' => [
                Select::make('brand')
                    ->label('品牌')
                    ->options([
                        'rolex' => 'Rolex',
                        'omega' => 'Omega',
                        'ap' => 'Audemars Piguet',
                    ])
                    ->native(false),
            ],
            'field-toggle' => [
                Toggle::make('published')->label('已上架'),
            ],
            'field-checkbox' => [
                CheckboxList::make('features')
                    ->label('特性')
                    ->options([
                        'water' => '防水',
                        'chrono' => '计时',
                        'gmt' => 'GMT',
                    ])
                    ->columns(2),
            ],
            'field-tags' => [
                TagsField::make('tags', '标签'),
            ],
            'field-icon' => [
                IconPicker::make('icon', '图标'),
            ],
            'field-listbox' => [
                ListboxField::make('roles', [
                    'admin' => '管理员',
                    'editor' => '编辑',
                    'viewer' => '访客',
                ], '角色'),
            ],
            'field-markdown' => [
                MarkdownField::make('markdown', '正文'),
            ],
            'form-block' => [
                Section::make('基本信息')
                    ->description('Soft 大圆角 Section')
                    ->schema([
                        TextInput::make('name')->label('名称'),
                        TextInput::make('sku')->label('SKU'),
                    ]),
                Section::make('更多设置')
                    ->collapsed()
                    ->schema([
                        Textarea::make('note')->label('备注')->rows(2),
                    ]),
            ],
            'form-column' => [
                Section::make('多列布局')
                    ->schema([
                        TextInput::make('name')->label('名称'),
                        TextInput::make('sku')->label('SKU'),
                        TextInput::make('price')->label('价格')->prefix('¥'),
                    ])
                    ->columns(3),
            ],
            'form-row' => [
                Fieldset::make('同行字段')
                    ->schema([
                        TextInput::make('name')->label('名称'),
                        TextInput::make('sku')->label('SKU'),
                        Select::make('status')
                            ->label('状态')
                            ->options([
                                'draft' => '草稿',
                                'online' => '上架',
                            ])
                            ->native(false),
                    ])
                    ->columns(3),
            ],
            'form-tab' => [
                Tabs::make('配置')
                    ->tabs([
                        Tab::make('基础')->schema([
                            TextInput::make('name')->label('名称'),
                            TextInput::make('sku')->label('SKU'),
                        ]),
                        Tab::make('定价')->schema([
                            TextInput::make('price')->label('价格')->prefix('¥'),
                        ]),
                    ]),
            ],
            'form-wizard' => [
                FormWizard::make([
                    FormWizard::step('基础', [
                        TextInput::make('name')->label('名称')->required(),
                    ]),
                    FormWizard::step('编码', [
                        TextInput::make('sku')->label('SKU')->required(),
                    ]),
                    FormWizard::step('完成', [
                        Select::make('status')
                            ->label('状态')
                            ->options([
                                'draft' => '草稿',
                                'online' => '上架',
                            ])
                            ->native(false),
                    ]),
                ])->skippable(),
            ],
            default => [
                TextInput::make('title')->label('标题'),
            ],
        };
    }
}
