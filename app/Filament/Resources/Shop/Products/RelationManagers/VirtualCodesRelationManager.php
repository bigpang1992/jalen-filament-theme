<?php

namespace App\Filament\Resources\Shop\Products\RelationManagers;

use App\Filament\Concerns\HasTranslatedRelationTitle;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Filament\Support\ForumAdmin;
use App\Filament\Support\ForumCommerceAdmin;
use App\Models\Shop\Product;
use App\Models\Shop\ShopVirtualCode;
use App\Support\Shop\ShopDigital;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class VirtualCodesRelationManager extends RelationManager
{
    use HasTranslatedRelationTitle;

    protected static string $relationship = 'virtualCodes';

    protected static string $titleTranslationKey = 'forum.virtual_codes';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Product && ShopDigital::usesCodes($ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ForumAdmin::column('code')->searchable(),
                ForumAdmin::column('issued_at')->dateTime('Y-m-d H:i')->sortable(),
                ForumCommerceAdmin::column('viewed_at')->dateTime('Y-m-d H:i'),
                ForumAdmin::column('revoked_at')->dateTime('Y-m-d H:i'),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                Action::make('import')
                    ->label(ForumAdmin::label('import_codes'))
                    ->visible(fn (): bool => ProductResource::canEdit($this->getOwnerRecord()))
                    ->schema([
                        Textarea::make('codes')->label(ForumAdmin::label('codes_input'))->rows(10)->required(),
                    ])
                    ->action(function (array $data, Action $action): void {
                        $product = $this->getOwnerRecord();
                        abort_unless($product instanceof Product && ProductResource::canEdit($product), 403);
                        $count = 0;
                        try {
                            $count = ShopDigital::importCodes($product, preg_split('/\R/', (string) $data['codes']) ?: []);
                        } catch (ValidationException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                            $action->halt();
                        }
                        Notification::make()->title(__('admin.forum.codes_imported', ['count' => $count]))->success()->send();
                    }),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->visible(fn (ShopVirtualCode $record): bool => $record->isAvailable() && ProductResource::canEdit($this->getOwnerRecord()))
                    ->using(fn (ShopVirtualCode $record): bool => ShopVirtualCode::query()->available()->whereKey($record->id)->delete() > 0)
                    ->after(function (): void {
                        $product = $this->getOwnerRecord();
                        if ($product instanceof Product) {
                            ShopDigital::syncCodeStock($product);
                        }
                    }),
            ]);
    }
}
