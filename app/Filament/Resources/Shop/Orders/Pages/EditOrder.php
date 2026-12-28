<?php

namespace App\Filament\Resources\Shop\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\Orders\Schemas\OrderEditGuard;
use App\Models\Shop\Order;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getActions(): array
    {
        return [
            ReplicateAction::make()
                ->hidden(fn (): bool => OrderEditGuard::isActive())
                ->color('gray')
                ->requiresConfirmation()
                ->excludeAttributes(['id', 'number', 'status', 'created_at', 'updated_at', 'deleted_at', 'forum_credits_used', 'forum_credit_discount', 'fulfilled_at'])
                ->mutateRecordDataUsing(function (array $data): array {
                    $data['number'] = 'OR-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
                    $data['status'] = OrderStatus::New;

                    return $data;
                }),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if ($record instanceof Order && OrderEditGuard::isActive()) {
            return OrderEditGuard::save($record, $data);
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
