<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\AgentLevels;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\AgentLevels\Pages\ManageDistAgentLevels;
use App\Models\Distribution\DistAgentLevel;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;

final class DistAgentLevelResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistAgentLevel::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/agent-levels';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.agent_levels');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.agent_levels');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('等级名称')->required()->maxLength(80),
            TextInput::make('slug')->label('标识')->required()->alphaDash()->unique(ignoreRecord: true)->maxLength(40),
            TextInput::make('rank')->label('级别序号')->numeric()->minValue(1)->unique(ignoreRecord: true)->required(),
            TextInput::make('rate')->label('极差佣金比例 (%)')->numeric()->minValue(0)->maxValue(80)->required(),
            TextInput::make('peer_rate')->label('平级奖比例 (%)')->numeric()->minValue(0)->maxValue(20)->default(0),
            TextInput::make('dividend_weight')->label('分红池权重')->numeric()->minValue(0)->default(0),
            TextInput::make('min_direct_count')->label('升级直推人数')->numeric()->minValue(0)->default(0),
            TextInput::make('min_team_count')->label('升级团队人数')->numeric()->minValue(0)->default(0),
            TextInput::make('min_personal_sales')->label('升级个人业绩')->numeric()->minValue(0)->default(0),
            TextInput::make('min_team_sales')->label('升级团队业绩')->numeric()->minValue(0)->default(0),
            Toggle::make('allow_region_agent')->label('允许申请美国区域代理'),
            Toggle::make('is_active')->label('启用')->default(true),
            TextInput::make('sort')->label('排序')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('rank')
            ->columns([
                TextColumn::make('rank')->label('等级')->sortable(),
                TextColumn::make('name')->label('名称')->searchable(),
                TextColumn::make('rate')->label('极差%')->suffix('%'),
                TextColumn::make('peer_rate')->label('平级%')->suffix('%'),
                TextColumn::make('dividend_weight')->label('分红权重'),
                TextColumn::make('min_team_sales')->label('团队业绩门槛'),
                IconColumn::make('allow_region_agent')->label('可做区代')->boolean(),
                IconColumn::make('is_active')->label('启用')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistAgentLevels::route('/')];
    }
}
