<?php

namespace App\Filament\Pages\Auth;

use Illuminate\Contracts\Support\Htmlable;
use Jalen\FilamentTheme\Auth\Pages\UsernameLogin;

class Login extends UsernameLogin
{
    protected string $view = 'filament.pages.auth.login';

    public function getHeading(): string|Htmlable
    {
        return 'Jalen Admin';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return '管理后台';
    }
}