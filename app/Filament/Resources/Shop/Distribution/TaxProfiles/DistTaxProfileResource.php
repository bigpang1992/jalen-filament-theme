<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\TaxProfiles;

use App\Enums\Distribution\TaxFormType;
use App\Filament\Clusters\Shop\ShopDistributionCluster;
use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Shop\Distribution\TaxProfiles\Pages\ManageDistTaxProfiles;
use App\Models\Distribution\DistTaxProfile;
use App\Support\Distribution\DistributionTaxService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Jalen\FilamentTheme\Foundation\Concerns\HasResourcePermissions;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DistTaxProfileResource extends Resource
{
    use GatesAppModule;
    use HasResourcePermissions;

    protected static string $appModule = 'shop';

    protected static string $permissionPrefix = 'shop';

    protected static ?string $model = DistTaxProfile::class;

    protected static ?string $cluster = ShopDistributionCluster::class;

    protected static ?string $slug = 'shop/distribution/tax-profiles';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return (string) __('distribution.nav.tax_profiles');
    }

    public static function getModelLabel(): string
    {
        return (string) __('distribution.nav.tax_profiles');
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
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('customer.name')->label('会员')->searchable(),
                TextColumn::make('tax_form_type')->label('表格')->formatStateUsing(fn ($state): string => $state instanceof TaxFormType ? $state->label() : (string) $state),
                TextColumn::make('legal_name')->label('法定名称')->searchable(),
                TextColumn::make('tax_id_last4')->label('税号（脱敏）')->formatStateUsing(fn ($state): string => filled($state) ? '***-**-'.$state : '—'),
                TextColumn::make('country')->label('国家'),
                TextColumn::make('status')->label('状态'),
                TextColumn::make('verified_at')->label('审核时间')->dateTime('Y-m-d H:i')->placeholder('待审核'),
            ])
            ->headerActions([
                Action::make('export1099')
                    ->label('导出 1099-NEC 报表')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->form([
                        TextInput::make('year')->label('公历年度')->numeric()->default((int) now()->year)->minValue(2020)->maxValue(2100)->required(),
                    ])
                    ->action(function (array $data): StreamedResponse {
                        $year = (int) $data['year'];
                        $rows = DistributionTaxService::annual1099Report($year);

                        return response()->streamDownload(static function () use ($rows, $year): void {
                            $out = fopen('php://output', 'w');
                            if ($out === false) {
                                return;
                            }
                            fputcsv($out, ['year', 'customer_id', 'total_settled_usd', 'tax_form', 'legal_name', 'masked_tax_id', 'threshold_reached']);
                            foreach ($rows as $row) {
                                fputcsv($out, [
                                    $year,
                                    $row['customer_id'],
                                    number_format((float) $row['total_settled'], 2, '.', ''),
                                    $row['tax_form'] ?? '',
                                    $row['legal_name'] ?? '',
                                    $row['masked_tax_id'],
                                    $row['threshold_reached'] ? 'YES' : 'NO',
                                ]);
                            }
                            fclose($out);
                        }, "1099-nec-{$year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
                    }),
            ])
            ->recordActions([
                Action::make('verify')
                    ->label('核验通过')
                    ->color('success')
                    ->visible(fn (DistTaxProfile $record): bool => static::adminHasPermission('update') && $record->status !== 'verified')
                    ->action(function (DistTaxProfile $record): void {
                        $adminId = FoundationConfig::authUser()?->getAuthIdentifier();
                        $record->forceFill([
                            'status' => 'verified',
                            'verified_at' => now(),
                            'verified_by' => $adminId ? (int) $adminId : null,
                        ])->save();
                        Notification::make()->title('税务资料已核验通过')->success()->send();
                    }),
                Action::make('reject')
                    ->label('驳回')
                    ->color('danger')
                    ->visible(fn (DistTaxProfile $record): bool => static::adminHasPermission('update') && $record->status !== 'rejected')
                    ->form([TextInput::make('notes')->label('驳回原因')->required()->maxLength(255)])
                    ->action(function (DistTaxProfile $record, array $data): void {
                        $record->forceFill(['status' => 'rejected', 'notes' => (string) $data['notes']])->save();
                        Notification::make()->title('已驳回税务资料')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDistTaxProfiles::route('/')];
    }
}
