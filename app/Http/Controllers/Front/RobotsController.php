<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\AppModules;
use App\Support\FrontLocale;
use Illuminate\Http\Response;
use Jalen\FilamentTheme\Foundation\FoundationConfig;

/**
 * /robots.txt：放行公开页，屏蔽后台与前台私有路径，并声明 sitemap。
 */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $admin = FoundationConfig::panelPath();
        $sitemap = url('/sitemap.xml');
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Disallow: /'.$admin,
            'Disallow: /'.$admin.'/',
        ];

        $private = [
            '/cart',
            '/checkout',
            '/orders',
            '/login',
            '/register',
            '/forgot',
            '/reset',
            '/account',
            '/search',
            '/cs',
            '/auth',
            '/stripe',
            '/payments',
            '/privacy',
            '/visual-edit',
            '/livewire',
        ];

        if (AppModules::hasForum()) {
            $private = [...$private, '/forum/my', '/forum/moderate', '/forum/new', '/forum/edit'];
        }

        foreach ($private as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        foreach (FrontLocale::codes() as $locale) {
            $prefix = '/'.$locale;
            foreach ($private as $path) {
                $lines[] = 'Disallow: '.$prefix.$path;
            }
        }

        $lines[] = 'Disallow: /api/';
        $lines[] = '';
        $lines[] = 'Sitemap: '.$sitemap;
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
