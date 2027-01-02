<?php

namespace App\Filament\Resources\Shop\CustomerGroups;

use App\Filament\Clusters\Shop\ShopCustomersCluster;
use App\Filament\Concerns\HasDemoResourceLabels;
use App\Filament\Resources\Shop\CustomerGroups\Pages\CreateShopCustomerGroup;
use App\Filament\Resources\Shop\CustomerGroups\Pages\EditShopCustomerGroup;
use App\Filament\Resources\Shop\CustomerGroups\Pages\ListShopCustomerGroups;
use App\Models\Shop\ShopCustomerGroup;
use BackedEnum;
use Filament\Actions\EditAction;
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

class ShopCustomerGroupResource extends Resource
{
    use HasDemoResourceLabels;

    protected static string $demoNavKey = 'shop_customer_groups';

    protected static string $demoGroupKey = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = ShopCustomerGroup::class;

    protected static ?string $slug = 'shop/customer-groups';

    protected static ?string $cluster = ShopCustomersCluster::class;

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string | BackedEnum | Htmlable | null
    {
        return Heroicon::OutlinedUserGroup;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(80),
            TextInput::make('discount_percent')
                ->label(__('admin.fields.discount_percent'))
                ->helperText(__('admin.helpers.discount_percent'))
                ->numeric()
                ->minValue(1)
                ->maxValue(100)
                ->default(100)
                ->required(),
            TextInput::make('level_rank')->label('等级序号')->numeric()->minValue(0)->default(0),
            Select::make('upgrade_mode')
                ->label('自动升级模式')
                ->options(['manual' => '手动', 'spend' => '按累计消费额', 'growth' => '按成长值'])
                ->default('manual')
                ->required(),
            TextInput::make('min_spend')->label('升级消费门槛 ($)')->numeric()->minValue(0)->default(0),
            TextInput::make('min_growth')->label('升级成长值门槛')->numeric()->minValue(0)->default(0),
            TextInput::make('maintain_spend')->label('保级消费额 ($)')->numeric()->minValue(0)->default(0),
            TextInput::make('validity_days')->label('有效期（天，0为永久）')->numeric()->minValue(0)->default(0),
            TextInput::make('points_rate')->label('积分倍率')->numeric()->minValue(0)->default(1),
            TextInput::make('sort')->label(__('admin.fields.sort'))->numeric()->default(0),
            Toggle::make('is_default')->label(__('admin.fields.is_default')),
            Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('discount_percent')->label(__('admin.fields.discount_percent')),
                TextColumn::make('level_rank')->label('等级')->sortable(),
                TextColumn::make('upgrade_mode')->label('升级方式'),
                TextColumn::make('min_spend')->label('消费门槛')->money('USD'),
                IconColumn::make('is_default')->boolean()->label(__('admin.fields.is_default')),
                IconColumn::make('is_active')->boolean()->label(__('admin.fields.is_active')),
            ])
            ->defaultSort('sort')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopCustomerGroups::route('/'),
            'create' => CreateShopCustomerGroup::route('/create'),
            'edit' => EditShopCustomerGroup::route('/{record}/edit'),
        ];
    }
}
