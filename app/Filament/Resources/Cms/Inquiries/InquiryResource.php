<?php

namespace App\Filament\Resources\Cms\Inquiries;

use App\Filament\Concerns\GatesAppModule;
use App\Filament\Resources\Cms\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Cms\Inquiries\Pages\ViewInquiry;
use App\Models\Cms\CmsInquiry;
use BackedEnum;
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
 * @extends Resource<CmsInquiry>
 */
class InquiryResource extends Resource
{
    use GatesAppModule;

    protected static string $appModule = 'cms';

    protected static string $appNavKey = 'cms_inquiries';

    protected static string $permissionPrefix = 'cms';

    protected static ?string $model = CmsInquiry::class;

    protected static ?string $slug = 'cms/inquiries';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 5;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedInbox;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label(__('admin.fields.name')),
            TextEntry::make('phone')->label(__('admin.fields.phone')),
            TextEntry::make('email')->label(__('admin.fields.email')),
            TextEntry::make('subject')->label(__('admin.cms.subject')),
            TextEntry::make('message')->label(__('admin.cms.message'))->columnSpanFull(),
            TextEntry::make('status')->label(__('admin.fields.status')),
            TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.fields.phone')),
                TextColumn::make('email')->label(__('admin.fields.email')),
                TextColumn::make('subject')->label(__('admin.cms.subject'))->limit(24),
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
            ->recordUrl(fn (Model $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInquiries::route('/'),
            'view' => ViewInquiry::route('/{record}'),
        ];
    }
}
