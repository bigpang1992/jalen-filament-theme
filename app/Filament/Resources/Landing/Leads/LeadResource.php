<?php

namespace App\Filament\Resources\Landing\Leads;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Landing\Leads\Pages\ListLeads;
use App\Filament\Resources\Landing\Leads\Pages\ViewLead;
use App\Models\Landing\LandingLead;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Resource<LandingLead>
 */
class LeadResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'landing';

    protected static string $appNavKey = 'landing_leads';

    protected static string $permissionPrefix = 'landing_leads';

    protected static ?string $model = LandingLead::class;

    protected static ?string $slug = 'landing/leads';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedClipboardDocumentList;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = once(fn (): int => (int) LandingLead::query()->where('status', 'new')->count());

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('page.title')->label(__('admin.landing.page')),
            TextEntry::make('name')->label(__('admin.fields.name')),
            TextEntry::make('phone')->label(__('admin.fields.phone')),
            TextEntry::make('email')->label(__('admin.fields.email')),
            TextEntry::make('message')->label(__('admin.cms.message'))->columnSpanFull(),
            TextEntry::make('status')->label(__('admin.fields.status')),
            TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('page.title')->label(__('admin.landing.page')),
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone')),
                TextColumn::make('email')->label(__('admin.fields.email')),
                TextColumn::make('status')->label(__('admin.fields.status')),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => __('admin.cms.inquiry_new'),
                    'done' => __('admin.cms.inquiry_done'),
                ]),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Model $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('mark_done')
                    ->label(__('admin.cms.mark_done'))
                    ->visible(fn (LandingLead $record): bool => $record->status !== 'done' && static::canEdit($record))
                    ->action(fn (LandingLead $record) => $record->update(['status' => 'done'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'view' => ViewLead::route('/{record}'),
        ];
    }
}
