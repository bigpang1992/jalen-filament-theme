<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Market Region & Overseas Compliance Defaults
    |--------------------------------------------------------------------------
    |
    | Values: overseas | global | cn
    | Controls default Pennant feature flags (market-overseas, cookie-consent)
    | without requiring separate code branches.
    |
    */
    'region' => strtolower(trim((string) env('APP_MARKET_REGION', 'overseas'))),

    'cookie_consent' => [
        // When null, automatically enabled for overseas and global regions.
        'enabled' => env('COOKIE_CONSENT_ENABLED') === null
            ? null
            : filter_var(env('COOKIE_CONSENT_ENABLED'), FILTER_VALIDATE_BOOLEAN),
        'cookie_name' => 'jalen_cookie_consent',
        'cookie_minutes' => 60 * 24 * 180,
    ],
];
