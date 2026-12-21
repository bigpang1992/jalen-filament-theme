<?php

namespace App\Filament\Resources\Cms\Links;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Support\FrontI18nForm;
use App\Filament\Resources\Cms\Links\Pages\ManageLinks;
use App\Models\Cms\CmsLink;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @extends Resource<CmsLink>
 */
class LinkResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_links';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsLink::class;

    protected static ?string $slug = 'cms/links';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 8;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedLink;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(120),
            TextInput::make('url')->label(__('admin.fields.website'))->required()->url()->maxLength(255),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
            FrontI18nForm::section(self::frontI18nSpec()),
        ]);
    }

    /**
     * @return list<array{name: string, type: string, label: string, max?: int, rows?: int, helper?: string}>
     */
    public static function frontI18nSpec(): array
    {
        return FrontI18nForm::linkSpec();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('url')->label(__('admin.fields.website'))->limit(40),
                TextColumn::make('sort')->label(__('admin.fields.sort'))->sortable(),
                IconColumn::make('is_visible')->label(__('admin.fields.is_visible'))->boolean(),
            ])
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data): array => FrontI18nForm::unpackFill($data, self::frontI18nSpec()))
                    ->mutateFormDataUsing(fn (array $data, $record): array => FrontI18nForm::packSave($data, self::frontI18nSpec(), $record->i18n ?? null)),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLinks::route('/'),
        ];
    }
}
