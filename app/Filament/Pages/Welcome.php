<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * 兼容旧收藏夹 /welcome：直接 302 到首页「仪表盘」，不再维护第二份欢迎页。
 */
class Welcome extends Page
{
    protected static string $routePath = 'welcome';

    protected static bool $shouldRegisterNavigation = false;

    public function mount(): void
    {
        throw new HttpResponseException(redirect()->to(Dashboard::getUrl()));
    }
}
