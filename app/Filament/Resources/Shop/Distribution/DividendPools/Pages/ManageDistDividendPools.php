<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\DividendPools\Pages;

use App\Filament\Resources\Shop\Distribution\DividendPools\DistDividendPoolResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistDividendPools extends ManageRecords
{
    protected static string $resource = DistDividendPoolResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
