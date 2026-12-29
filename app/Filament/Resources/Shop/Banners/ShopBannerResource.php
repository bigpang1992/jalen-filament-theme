<?php

namespace App\Filament\Resources\Shop\Banners;

use App\Filament\Clusters\Shop\ShopFulfillmentCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\Banners\Pages\CreateShopBanner;
use App\Filament\Resources\Shop\Banners\Pages\EditShopBanner;
use App\Filament\Resources\Shop\Banners\Pages\ListShopBanners;
use App\Models\Shop\ShopBanner;
use App\Support\Shop\ShopLink;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\ImageUpload;
use Jalen\FilamentTheme\Support\AdminUpload;

class ShopBannerResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_banners';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopBanner::class;

    protected static ?string $slug = 'shop/banners';

    protected static ?string $cluster = ShopFulfillmentCluster::class;

    protected static ?int $navigationSort = 3;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedPhoto;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(80),
            Hidden::make('current_image')->dehydrated(false),
            AdminUpload::applyImageLimits(
                ImageUpload::style(
                    FileUpload::make('image')
                        ->label(__('admin.fields.image'))
                        ->disk('public')
                        ->directory('shop/banners')
                        ->nullable(),
                    ImageUpload::VARIANT_COVER
                ),
                2048
            ),
            TextInput::make('url')
                ->label(__('admin.fields.url'))
                ->maxLength(255)
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (filled($value) && ! ShopLink::isSafe(trim((string) $value))) {
                        $fail(__('forum_commerce.error_link'));
                    }
                }),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_visible')->label(__('admin.fields.is_visible'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label(__('admin.fields.image'))->getStateUsing(fn (ShopBanner $record): string => $record->imageUrl()),
                TextColumn::make('title')->label(__('admin.fields.title')),
                TextColumn::make('url')->label(__('admin.fields.url')),
                TextColumn::make('sort')->label(__('admin.fields.sort')),
                IconColumn::make('is_visible')->boolean()->label(__('admin.fields.is_visible')),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopBanners::route('/'),
            'create' => CreateShopBanner::route('/create'),
            'edit' => EditShopBanner::route('/{record}/edit'),
        ];
    }
}
