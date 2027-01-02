<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Applications;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\Applications\Pages\ManageDistApplications;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistApplication;
use App\Models\Distribution\DistRegionAgent;
use App\Support\Distribution\DistributionNotifier;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

final class DistApplicationResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistApplication::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/applications';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return '资格申请审核';
    }

    public static function getModelLabel(): string
    {
        return '资格申请审核';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('customer.name')->label('申请会员')->searchable(),
                TextColumn::make('type')->label('类型'),
                TextColumn::make('region.code')->label('申请区域')->placeholder('—'),
                TextColumn::make('social_channel')->label('推广渠道')->placeholder('—'),
                TextColumn::make('note')->label('备注')->placeholder('—'),
                TextColumn::make('status')->label('状态'),
                TextColumn::make('created_at')->label('申请时间')->dateTime('Y-m-d H:i'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('审核通过')
                    ->color('success')
                    ->visible(fn (DistApplication $record): bool => static::adminHasPermission('update') && $record->status === 'pending')
                    ->form(static fn (DistApplication $record): array => $record->type === 'region_agent' ? [
                        TextInput::make('rate')->label('区域佣金比例 (%)')->numeric()->minValue(0.1)->maxValue(30)->required()->default(5),
                        DateTimePicker::make('starts_at')->label('生效时间')->default(now()),
                        DateTimePicker::make('ends_at')->label('到期时间')->nullable(),
                    ] : [])
                    ->action(function (DistApplication $record, array $data): void {
                        $error = DB::transaction(function () use ($record, $data): ?string {
                            $locked = DistApplication::query()->lockForUpdate()->findOrFail($record->id);
                            if ($locked->status !== 'pending') {
                                return '该申请已处理';
                            }

                            if ($locked->type === 'region_agent') {
                                if (! $locked->region_id) {
                                    return '申请缺少目标区域';
                                }
                                $occupied = DistRegionAgent::query()
                                    ->where('region_id', $locked->region_id)
                                    ->where('status', 'active')
                                    ->exists();
                                if ($occupied) {
                                    return '该区域已存在生效中的代理，请先处理旧代理';
                                }
                                DistRegionAgent::query()->create([
                                    'region_id' => $locked->region_id,
                                    'customer_id' => $locked->customer_id,
                                    'rate' => (float) ($data['rate'] ?? 5.0),
                                    'status' => 'active',
                                    'starts_at' => $data['starts_at'] ?? now(),
                                    'ends_at' => $data['ends_at'] ?? null,
                                    'notes' => '由资格申请 #'.$locked->id.' 审核通过创建',
                                ]);
                            } elseif ($locked->type === 'distributor' && $locked->customer) {
                                $baseLevel = DistAgentLevel::query()->where('is_active', true)->orderBy('rank')->first();
                                $locked->customer->forceFill([
                                    'is_distributor' => true,
                                    'dist_agent_level_id' => $locked->customer->dist_agent_level_id ?? $baseLevel?->id,
                                ])->save();
                            }

                            $locked->forceFill([
                                'status' => 'approved',
                                'admin_user_id' => FoundationConfig::authUser()?->getAuthIdentifier(),
                                'reviewed_at' => now(),
                            ])->save();

                            return null;
                        });

                        if ($error !== null) {
                            Notification::make()->title($error)->danger()->send();

                            return;
                        }
                        DistributionNotifier::applicationReviewed($record->fresh() ?? $record);
                        Notification::make()->title('申请已通过并生效')->success()->send();
                    }),
                Action::make('reject')
                    ->label('驳回')
                    ->color('danger')
                    ->visible(fn (DistApplication $record): bool => static::adminHasPermission('update') && $record->status === 'pending')
                    ->form([TextInput::make('review_note')->label('驳回原因')->required()->maxLength(255)])
                    ->action(function (DistApplication $record, array $data): void {
                        $record->forceFill([
                            'status' => 'rejected',
                            'review_note' => (string) $data['review_note'],
                            'admin_user_id' => FoundationConfig::authUser()?->getAuthIdentifier(),
                            'reviewed_at' => now(),
                        ])->save();
                        DistributionNotifier::applicationReviewed($record->fresh() ?? $record);
                        Notification::make()->title('申请已驳回')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistApplications::route('/')];
    }
}
