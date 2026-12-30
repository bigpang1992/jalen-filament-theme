<?php

declare(strict_types=1);

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\MarketRegion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

final class PrivacyConsentController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'choice' => ['required', 'in:accepted,essential'],
        ]);

        Cookie::queue(cookie(
            name: MarketRegion::cookieName(),
            value: $data['choice'],
            minutes: MarketRegion::cookieMinutes(),
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'choice' => $data['choice']]);
        }

        return back();
    }
}
