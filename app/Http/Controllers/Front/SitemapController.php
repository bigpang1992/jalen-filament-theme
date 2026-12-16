<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\FrontLocale;
use App\Support\FrontTemplates;
use Illuminate\Http\Response;

/**
 * /sitemap.xml：每个前台页面 × 每种语言一条，附 xhtml:link hreflang 互指。
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = [
            ['front.home', []],
            ['front.about', []],
            ['front.docs', []],
            ['front.ai', []],
            ['front.templates.index', []],
        ];

        foreach (FrontTemplates::all() as $template) {
            $pages[] = ['front.templates.show', ['slug' => $template['slug']]];
        }

        $entries = [];

        foreach ($pages as [$name, $params]) {
            $alternates = [];

            foreach (FrontLocale::codes() as $code) {
                $alternates[FrontLocale::htmlLang($code)] = route($name, [...$params, 'locale' => $code]);
            }

            foreach ($alternates as $url) {
                $entries[] = ['loc' => $url, 'alternates' => $alternates];
            }
        }

        return response()
            ->view('front.sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
