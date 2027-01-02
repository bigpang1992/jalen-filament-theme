<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\RegionAgents;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\RegionAgents\Pages\ManageDistRegionAgents;
use App\Models\Distribution\DistRegion;
use App\Models\Distribution\DistRegionAgent;
use App\Models\Shop\Customer;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

final class DistRegionAgentResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistRegionAgent::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/region-agents';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAmericas;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.region_agents');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.region_agents');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('region_id')
                ->label('美国代理区域')
                ->options(fn (): array => DistRegion::query()->where('level', '!=', 'country')->orderBy('code')->get()->mapWithKeys(fn (DistRegion $r): array => [$r->id => "{$r->code} - {$r->name}"])->all())
                ->searchable()
                ->required(),
            Select::make('customer_id')
                ->label('代理会员')
                ->searchable()
                ->required()
                ->getSearchResultsUsing(fn (string $search): array => Customer::query()
                    ->whereNotNull('password')
                    ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('invite_code', 'like', "%{$search}%"))
                    ->orderBy('id')
                    ->limit(30)
                    ->get(['id', 'name', 'email'])
                    ->mapWithKeys(fn (Customer $c): array => [$c->id => "#{$c->id} {$c->name} ({$c->email})"])
                    ->all())
                ->getOptionLabelUsing(function (mixed $value): ?string {
                    if (! is_numeric($value)) {
                        return null;
                    }
                    $c = Customer::query()->find((int) $value, ['id', 'name', 'email']);

                    return $c ? "#{$c->id} {$c->name} ({$c->email})" : null;
                }),
            TextInput::make('rate')->label('区域佣金比例 (%)')->numeric()->minValue(0)->maxValue(30)->required(),
            Select::make('status')->label('状态')->options(['active' => '生效中', 'paused' => '已暂停', 'expired' => '已过期'])->default('active')->required(),
            DateTimePicker::make('starts_at')->label('生效时间')->nullable(),
            DateTimePicker::make('ends_at')->label('到期时间')->nullable(),
            TextInput::make('notes')->label('备注')->maxLength(255)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('region.code')->label('区域编码')->searchable(),
                TextColumn::make('region.name')->label('区域名称'),
                TextColumn::make('customer.name')->label('代理会员')->searchable(),
                TextColumn::make('rate')->label('比例%')->suffix('%'),
                TextColumn::make('status')->label('状态'),
                TextColumn::make('starts_at')->label('生效时间')->dateTime('Y-m-d'),
                TextColumn::make('ends_at')->label('到期时间')->dateTime('Y-m-d'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistRegionAgents::route('/')];
    }
}
