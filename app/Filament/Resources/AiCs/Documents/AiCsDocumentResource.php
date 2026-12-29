<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Documents;

use App\Filament\Concerns\GatesAiCs;
use App\Filament\Resources\AiCs\Documents\Pages\CreateAiCsDocument;
use App\Filament\Resources\AiCs\Documents\Pages\ListAiCsDocuments;
use App\Filament\Resources\AiCs\Documents\Pages\ViewAiCsDocument;
use App\Models\AiCs\AiCsDocument;
use App\Support\AiCs\AiCsDocuments;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends resource<AiCsDocument>
 */
class AiCsDocumentResource extends Resource
{
    use GatesAiCs;

    protected static string $appModule = 'ai_cs';

    protected static string $permissionPrefix = 'ai_cs';

    protected static ?string $model = AiCsDocument::class;

    protected static ?string $slug = 'ai-cs/documents';

    protected static ?int $navigationSort = 3;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedDocumentText;
    }

    public static function getNavigationLabel(): string
    {
        return (string) __('admin.nav.ai_cs_documents');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.nav.ai_cs_documents');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function form(Schema $schema): Schema
    {
        $maxKb = (int) config('ai-cs.max_upload_kb', 5120);

        return $schema->components([
            TextInput::make('title')->label(__('admin.fields.title'))->required()->maxLength(160),
            Toggle::make('is_internal')->label(__('admin.ai_cs.internal'))
                ->helperText(__('admin.ai_cs.internal_help'))
                ->inline(false),
            FileUpload::make('upload')
                ->label(__('admin.ai_cs.file'))
                ->disk((string) config('ai-cs.disk', 'local'))
                ->directory((string) config('ai-cs.directory', 'ai-cs'))
                ->visibility('private')
                ->acceptedFileTypes([
                    'text/plain',
                    'text/markdown',
                    'application/pdf',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ])
                ->maxSize($maxKb)
                ->required()
                ->storeFileNamesIn('original_upload_name')
                ->downloadable(false)
                ->openable(false)
                ->previewable(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.fields.title'))->searchable(),
                TextColumn::make('original_name')->label(__('admin.ai_cs.file'))->limit(24),
                TextColumn::make('status')->label(__('admin.fields.status'))
                    ->formatStateUsing(fn (?string $state): string => (string) __('admin.ai_cs.status_'.$state)),
                IconColumn::make('is_enabled')->label(__('admin.ai_cs.enabled'))->boolean(),
                IconColumn::make('is_internal')->label(__('admin.ai_cs.internal'))->boolean(),
                TextColumn::make('parsed_at')->label(__('admin.ai_cs.parsed_at'))->dateTime(),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Model $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
                Action::make('retry')
                    ->label(__('admin.ai_cs.retry'))
                    ->visible(fn (AiCsDocument $record): bool => $record->status === AiCsDocument::STATUS_FAILED && static::canEdit($record))
                    ->action(fn (AiCsDocument $record) => AiCsDocuments::parse($record)),
                Action::make('toggle')
                    ->label(__('admin.ai_cs.toggle'))
                    ->visible(fn (): bool => static::canEditAny())
                    ->action(fn (AiCsDocument $record) => AiCsDocuments::setEnabled($record, ! $record->is_enabled)),
                Action::make('internal')
                    ->label(__('admin.ai_cs.internal_toggle'))
                    ->visible(fn (): bool => static::canEditAny())
                    ->action(fn (AiCsDocument $record) => AiCsDocuments::setInternal($record, ! $record->is_internal)),
                DeleteAction::make()->using(function (AiCsDocument $record): void {
                    AiCsDocuments::delete($record);
                }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiCsDocuments::route('/'),
            'create' => CreateAiCsDocument::route('/create'),
            'view' => ViewAiCsDocument::route('/{record}'),
        ];
    }
}
