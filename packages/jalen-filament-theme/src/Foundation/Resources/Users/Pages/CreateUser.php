<?php

namespace Jalen\FilamentTheme\Foundation\Resources\Users\Pages;

use Filament\Resources\Pages\CreateRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenCreateFormActions;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;

class CreateUser extends CreateRecord
{
    use HasFullWidthForm;
    use HasJalenCreateFormActions;

    protected static string $resource = UserResource::class;
}
