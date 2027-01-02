<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Regions;

use App\Enums\Distribution\RegionLevel;
use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\Regions\Pages\ManageDistRegions;
use App\Models\Distribution\DistRegion;
use App\Support\Distribution\UsRegionNormalizer;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

final class DistRegionResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistRegion::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/regions';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.regions');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.regions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label('唯一编码')->helperText('例：US-CA 或 US-CA-90001')->required()->unique(ignoreRecord: true)->maxLength(40),
            Select::make('level')
                ->label('层级')
                ->options([
                    RegionLevel::State->value => RegionLevel::State->label(),
                    RegionLevel::County->value => RegionLevel::County->label(),
                    RegionLevel::Zip->value => RegionLevel::Zip->label(),
                ])
                ->required(),
            TextInput::make('name')->label('区域名称')->required()->maxLength(120),
            Select::make('state_code')->label('美国州 (State)')->options(UsRegionNormalizer::stateOptions())->searchable()->nullable(),
            TextInput::make('zip_code')->label('5 位邮编 (ZIP)')->maxLength(10)->nullable(),
            TextInput::make('fips_code')->label('FIPS 编码')->maxLength(10)->nullable(),
            Select::make('parent_id')
                ->label('父级区域')
                ->options(fn (): array => DistRegion::query()->whereIn('level', ['country', 'state', 'county'])->orderBy('code')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
            Toggle::make('is_active')->label('启用')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('编码')->searchable()->sortable(),
                TextColumn::make('level')->label('层级')->formatStateUsing(fn ($state): string => $state instanceof RegionLevel ? $state->label() : (string) $state),
                TextColumn::make('name')->label('名称')->searchable(),
                TextColumn::make('state_code')->label('州'),
                TextColumn::make('zip_code')->label('ZIP')->placeholder('—'),
                IconColumn::make('is_active')->label('启用')->boolean(),
            ])
            ->filters([
                SelectFilter::make('level')->label('层级')->options([
                    RegionLevel::State->value => RegionLevel::State->label(),
                    RegionLevel::County->value => RegionLevel::County->label(),
                    RegionLevel::Zip->value => RegionLevel::Zip->label(),
                ]),
                SelectFilter::make('state_code')->label('美国州')->options(UsRegionNormalizer::stateOptions()),
                TernaryFilter::make('is_active')->label('启用状态'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistRegions::route('/')];
    }
}
