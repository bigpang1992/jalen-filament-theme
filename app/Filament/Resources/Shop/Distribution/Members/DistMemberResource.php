<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Members;

use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\Members\Pages\ManageDistMembers;
use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistLedgerLog;
use App\Models\Distribution\DistRelationLog;
use App\Models\Shop\Customer;
use App\Support\Distribution\DistributionTreeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

final class DistMemberResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = Customer::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/members';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.members');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.members');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNotNull('password')
            ->with(['parent', 'agentLevel', 'customerGroup', 'distStat', 'distAccount']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Toggle::make('is_distributor')->label('分销商资格'),
            Select::make('dist_agent_level_id')
                ->label('代理等级')
                ->options(fn (): array => DistAgentLevel::query()->orderBy('rank')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('name')->label('会员')->searchable(),
                TextColumn::make('invite_code')->label('邀请码')->searchable(),
                TextColumn::make('parent.name')->label('直推上级')->placeholder('—'),
                TextColumn::make('customerGroup.name')->label('会员等级')->placeholder('—'),
                TextColumn::make('agentLevel.name')->label('代理等级')->placeholder('—'),
                IconColumn::make('is_distributor')->label('分销商')->boolean(),
                TextColumn::make('distStat.direct_count')->label('直推')->default(0),
                TextColumn::make('distStat.team_count')->label('团队')->default(0),
                TextColumn::make('distStat.team_sales')->label('团队业绩')->money('USD')->default(0),
                TextColumn::make('distAccount.pending_amount')->label('待结算')->money('USD')->default(0),
                TextColumn::make('distAccount.available_amount')->label('可提现')->money('USD')->default(0),
            ])
            ->filters([
                TernaryFilter::make('is_distributor')->label('分销商资格'),
                SelectFilter::make('dist_agent_level_id')
                    ->label('代理等级')
                    ->options(fn (): array => DistAgentLevel::query()->orderBy('rank')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('network')
                    ->label('关系树')
                    ->icon(Heroicon::OutlinedShare)
                    ->modalHeading('上下级关系链')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('关闭')
                    ->schema(static function (Customer $record): array {
                        $ancestorIds = array_slice(DistributionTreeService::ancestorIds((int) $record->id, false), 0, 10);
                        $ancestors = $ancestorIds === []
                            ? collect()
                            : Customer::query()->with('agentLevel')->whereIn('id', $ancestorIds)->get()->keyBy('id');
                        $upHtml = $ancestorIds === []
                            ? '<li>当前为顶级会员</li>'
                            : collect($ancestorIds)->map(static function (int $id, int $idx) use ($ancestors): string {
                                $c = $ancestors->get($id);
                                if (! $c) {
                                    return '';
                                }
                                $depth = $idx + 1;
                                $lvl = e((string) ($c->agentLevel->name ?? '—'));

                                return "<li>L+{$depth} · #{$c->id} ".e((string) $c->name)." ({$lvl})</li>";
                            })->implode('');

                        $directs = Customer::query()->with(['agentLevel', 'distStat'])->where('parent_id', $record->id)->orderByDesc('id')->limit(30)->get();
                        $downHtml = $directs->isEmpty()
                            ? '<li>暂无直推下级</li>'
                            : $directs->map(static fn (Customer $c): string => '<li>L-1 · #'.$c->id.' '.e((string) $c->name).' ('.e((string) ($c->agentLevel->name ?? '—')).' · 团队 '.($c->distStat->team_count ?? 0).' 人)</li>')->implode('');

                        return [
                            Placeholder::make('up')->label('上级链（近 10 级）')->content(new HtmlString('<ul>'.$upHtml.'</ul>')),
                            Placeholder::make('down')->label('直推下级（近 30 人）')->content(new HtmlString('<ul>'.$downHtml.'</ul>')),
                        ];
                    }),
                Action::make('history')
                    ->label('审计/流水')
                    ->icon(Heroicon::OutlinedClock)
                    ->modalHeading('关系变更与账本流水')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('关闭')
                    ->schema(static function (Customer $record): array {
                        $rels = DistRelationLog::query()->where('customer_id', $record->id)->latest('id')->limit(15)->get();
                        $logs = DistLedgerLog::query()->where('customer_id', $record->id)->latest('id')->limit(15)->get();

                        $relHtml = $rels->isEmpty()
                            ? '<li>暂无关系变更记录</li>'
                            : $rels->map(static fn (DistRelationLog $r): string => '<li>'.e((string) $r->created_at).' · '.e($r->action).' · '.($r->from_parent_id ?? '顶级').' → '.($r->to_parent_id ?? '顶级').' (影响 '.$r->affected_count.' 人) · '.e((string) $r->reason).'</li>')->implode('');
                        $logHtml = $logs->isEmpty()
                            ? '<li>暂无佣金账本流水</li>'
                            : $logs->map(static fn (DistLedgerLog $l): string => '<li>'.e((string) $l->created_at).' · '.e($l->type).' ['.$l->bucket.'] '.$l->delta.' (余额 '.$l->balance_after.') · '.e((string) $l->memo).'</li>')->implode('');

                        return [
                            Placeholder::make('rel')->label('换线与绑定审计')->content(new HtmlString('<ul>'.$relHtml.'</ul>')),
                            Placeholder::make('log')->label('佣金账本流水（近 15 条）')->content(new HtmlString('<ul>'.$logHtml.'</ul>')),
                        ];
                    }),
                Action::make('reassign')
                    ->label('换线')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('warning')
                    ->visible(fn (): bool => static::adminHasPermission('update'))
                    ->form([
                        Select::make('new_parent_id')
                            ->label('新上级（留空则脱钩为顶级）')
                            ->searchable()
                            ->nullable()
                            ->getSearchResultsUsing(fn (string $search, Customer $record): array => Customer::query()
                                ->whereKeyNot($record->id)
                                ->whereNotNull('password')
                                ->where(fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('invite_code', 'like', "%{$search}%"))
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
                        TextInput::make('reason')->label('换线原因')->required()->maxLength(200),
                    ])
                    ->action(function (Customer $record, array $data): void {
                        try {
                            $newParentId = filled($data['new_parent_id'] ?? null) ? (int) $data['new_parent_id'] : null;
                            $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                            $affected = DistributionTreeService::reassign(
                                (int) $record->id,
                                $newParentId,
                                $adminId ? (int) $adminId : null,
                                (string) $data['reason'],
                            );
                            Notification::make()->title("换线完成，受影响子树节点 {$affected} 人")->success()->send();
                        } catch (ValidationException $e) {
                            Notification::make()->title(collect($e->errors())->flatten()->first() ?? '换线失败')->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistMembers::route('/')];
    }
}
