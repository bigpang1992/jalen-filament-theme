<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\FrontLocale;
use App\Support\Mobile\FrontDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ViewModeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(FrontDevice::enabled(), 404);

        $mode = $request->input('mode');
        abort_unless(is_string($mode) && in_array($mode, FrontDevice::MODES, true), 422);

        $home = (string) (parse_url(FrontLocale::homeUrl(), PHP_URL_PATH) ?: '/');
        $target = FrontDevice::safeReturn($request->input('return'), $home);
        $response = new RedirectResponse($target, 303);
        $response->headers->set('Cache-Control', 'no-store, private');

        if ($mode === FrontDevice::AUTO) {
            return $response->withoutCookie(FrontDevice::cookieName());
        }

        return $response->withCookie(cookie(
            FrontDevice::cookieName(),
            $mode,
            (int) config('front-mobile.cookie_minutes', 43200),
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));
    }
}
