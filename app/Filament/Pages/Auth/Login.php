<?php

namespace App\Filament\Pages\Auth;

use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\Auth\Pages\UsernameLogin;

class Login extends UsernameLogin
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.pages.auth.login';

    public function getHeading(): string|Htmlable
    {
        return __('jalen-filament-theme::foundation.auth.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('jalen-filament-theme::foundation.auth.form_subheading');
    }

    public function getExtraBodyAttributes(): array
    {
        return [
            ...parent::getExtraBodyAttributes(),
            'class' => 'admin-login-soft',
        ];
    }
}
