<?php

namespace Jalen\FilamentTheme\Foundation\Resources\Users\Pages;

use Filament\Resources\Pages\EditRecord;
use Jalen\FilamentTheme\Foundation\Concerns\HasFullWidthForm;
use Jalen\FilamentTheme\Foundation\Concerns\HasJalenEditFormActions;
use Jalen\FilamentTheme\Foundation\Resources\Users\UserResource;

class EditUser extends EditRecord
{
    use HasFullWidthForm;
    use HasJalenEditFormActions;

    protected static string $resource = UserResource::class;
}
