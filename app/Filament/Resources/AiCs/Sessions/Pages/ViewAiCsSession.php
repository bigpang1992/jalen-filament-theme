<?php

declare(strict_types=1);

namespace App\Filament\Resources\AiCs\Sessions\Pages;

use App\Filament\Resources\AiCs\Sessions\AiCsSessionResource;
use App\Models\AiCs\AiCsMessage;
use App\Models\AiCs\AiCsSession;
use App\Support\AiCs\AiCsSessions;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;

class ViewAiCsSession extends ViewRecord
{
    protected static string $resource = AiCsSessionResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('customer.name')->label(__('admin.ai_cs.customer'))->placeholder(__('admin.ai_cs.guest')),
            TextEntry::make('locale')->label(__('admin.ai_cs.locale')),
            TextEntry::make('human_reason')->label(__('admin.ai_cs.human_reason'))->placeholder('—'),
            RepeatableEntry::make('messages')
                ->label(__('admin.ai_cs.messages'))
                ->schema([
                    TextEntry::make('role')->label(__('admin.ai_cs.role')),
                    TextEntry::make('body')->label(__('admin.ai_cs.chunk_body')),
                    TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $limit = max(10, (int) config('ai-cs.max_history', 40));
        if ($this->record instanceof AiCsSession) {
            $this->record->load([
                'customer',
                'messages' => fn ($query) => $query->orderByDesc('id')->limit($limit),
            ]);
            $this->record->setRelation('messages', $this->record->messages->sortBy('id')->values());
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label(__('admin.ai_cs.reply'))
                ->visible(fn (): bool => AiCsSessionResource::canEdit($this->record))
                ->schema([
                    Textarea::make('body')->label(__('admin.ai_cs.reply'))->required()->rows(4)->maxLength(2000),
                ])
                ->action(function (array $data): void {
                    $user = FoundationConfig::authUser();
                    abort_unless($user instanceof AdminUser && $user->hasPermission('ai_cs.update'), 403);
                    /** @var AiCsSession $record */
                    $record = $this->record;
                    $body = trim((string) ($data['body'] ?? ''));
                    if ($body === '') {
                        return;
                    }
                    AiCsSessions::add($record, AiCsMessage::ROLE_STAFF, mb_substr($body, 0, 2000), null, (int) $user->id);
                    $record->needs_human = false;
                    $record->save();
                    $this->record->load('messages');
                    Notification::make()->title(__('admin.ai_cs.replied'))->success()->send();
                }),
        ];
    }
}
