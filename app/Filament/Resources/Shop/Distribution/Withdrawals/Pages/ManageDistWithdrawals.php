<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Distribution\Withdrawals\Pages;

use App\Filament\Resources\Shop\Distribution\Withdrawals\DistWithdrawalResource;
use Filament\Resources\Pages\ManageRecords;

final class ManageDistWithdrawals extends ManageRecords
{
    protected static string $resource = DistWithdrawalResource::class;
}
