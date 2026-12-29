<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Documents\Pages;

use App\Filament\Resources\AiCs\Documents\AiCsDocumentResource;
use App\Models\AiCs\AiCsDocument;
use App\Support\AiCs\AiCsDocuments;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ViewAiCsDocument extends ViewRecord
{
    protected static string $resource = AiCsDocumentResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('title')->label(__('admin.fields.title')),
            TextEntry::make('original_name')->label(__('admin.ai_cs.file')),
            TextEntry::make('status')->label(__('admin.fields.status'))
                ->formatStateUsing(fn (?string $state): string => (string) __('admin.ai_cs.status_'.$state)),
            TextEntry::make('error_message')->label(__('admin.ai_cs.error'))->placeholder('—'),
            RepeatableEntry::make('chunks')
                ->label(__('admin.ai_cs.chunks'))
                ->schema([
                    TextEntry::make('heading')->label(__('admin.ai_cs.heading')),
                    TextEntry::make('body')->label(__('admin.ai_cs.chunk_body'))->limit(240),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->record->load('chunks');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retry')
                ->label(__('admin.ai_cs.retry'))
                ->visible(fn (): bool => $this->record instanceof AiCsDocument && $this->record->status === AiCsDocument::STATUS_FAILED && AiCsDocumentResource::canEdit($this->record))
                ->action(function (): void {
                    /** @var AiCsDocument $record */
                    $record = $this->record;
                    AiCsDocuments::parse($record);
                    $this->refreshFormData(['status']);
                }),
            Action::make('replace')
                ->label(__('admin.ai_cs.replace'))
                ->visible(fn (): bool => $this->record instanceof AiCsDocument && AiCsDocumentResource::canEdit($this->record))
                ->schema([
                    FileUpload::make('upload')
                        ->label(__('admin.ai_cs.file'))
                        ->disk((string) config('ai-cs.disk', 'local'))
                        ->directory((string) config('ai-cs.directory', 'ai-cs'))
                        ->visibility('private')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = is_array($data['upload'] ?? null) ? (string) (($data['upload'][0] ?? '')) : (string) ($data['upload'] ?? '');
                    $disk = (string) config('ai-cs.disk', 'local');
                    if ($path === '' || ! Storage::disk($disk)->exists($path)) {
                        throw ValidationException::withMessages(['upload' => __('admin.ai_cs.upload_invalid')]);
                    }
                    /** @var AiCsDocument $record */
                    $record = $this->record;
                    $tmp = Storage::disk($disk)->path($path);
                    $original = $record->original_name ?: basename($path);
                    $upload = new UploadedFile($tmp, $original, null, null, true);
                    AiCsDocuments::replaceUpload($record, $upload);
                    if ($path !== $record->fresh()?->stored_path) {
                        Storage::disk($disk)->delete($path);
                    }
                }),
        ];
    }
}
