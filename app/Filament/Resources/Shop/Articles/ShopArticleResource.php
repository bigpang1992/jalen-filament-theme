<?php

namespace App\Filament\Resources\Shop\Articles;

use App\Filament\Clusters\Shop\ShopFulfillmentCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Articles\Pages\CreateShopArticle;
use App\Filament\Resources\Shop\Articles\Pages\EditShopArticle;
use App\Filament\Resources\Shop\Articles\Pages\ListShopArticles;
use App\Models\Shop\ShopArticle;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

class ShopArticleResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_articles';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopArticle::class;

    protected static ?string $slug = 'shop/articles';

    protected static ?string $cluster = ShopFulfillmentCluster::class;

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedNewspaper;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('kind')->label(__('admin.fields.type'))->options([
                'news' => __('admin.fields.shop_news'),
                'help' => __('admin.fields.shop_help'),
                'page' => __('admin.fields.shop_page'),
            ])->required(),
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(120),
            TextInput::make('slug')->label(__('admin.fields.slug'))->required()->maxLength(80)->unique(ignoreRecord: true),
            TextInput::make('excerpt')->label(__('admin.fields.excerpt'))->maxLength(200),
            RichEditor::make('body')->label(__('admin.fields.content'))->required()->columnSpanFull(),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            DateTimePicker::make('published_at')->label(__('admin.fields.published_at')),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kind')->label(__('admin.fields.type')),
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('slug')->label(__('admin.fields.slug')),
                IconColumn::make('is_visible')->boolean()->label(__('admin.fields.is_visible')),
                TextColumn::make('published_at')->label(__('admin.fields.published_at'))->dateTime(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopArticles::route('/'),
            'create' => CreateShopArticle::route('/create'),
            'edit' => EditShopArticle::route('/{record}/edit'),
        ];
    }
}
