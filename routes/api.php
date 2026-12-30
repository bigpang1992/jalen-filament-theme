<?php

declare(strict_types=1);

use App\Support\GlobalSearch;
use App\Support\SiteKind;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', static fn (): JsonResponse => response()->json([
        'status' => 'ok',
        'site_kind' => SiteKind::current(),
        'features' => [
            'shop_storefront' => Feature::active('shop-storefront'),
            'forum_community' => Feature::active('forum-community'),
            'ai_customer_service' => Feature::active('ai-customer-service'),
            'market_overseas' => Feature::active('market-overseas'),
            'social_login' => Feature::active('social-login'),
            'stripe_payments' => Feature::active('stripe-payments'),
            'realtime_broadcast' => Feature::active('realtime-broadcast'),
            'cookie_consent' => Feature::active('cookie-consent'),
        ],
    ]));

    Route::get('/search', static function (Request $request): JsonResponse {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        return response()->json([
            'query' => $validated['q'],
            'results' => GlobalSearch::search($validated['q'], (int) ($validated['limit'] ?? 10)),
        ]);
    })->middleware('throttle:60,1');

    Route::middleware('auth:sanctum')->get('/me', static function (Request $request): JsonResponse {
        $user = $request->user();

        return response()->json([
            'id' => $user?->getAuthIdentifier(),
            'name' => $user?->name ?? null,
            'email' => $user?->email ?? null,
            'type' => $user !== null ? class_basename($user) : null,
        ]);
    });
});
