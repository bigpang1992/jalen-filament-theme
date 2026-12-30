<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Social OAuth Login (Laravel Socialite)
    |--------------------------------------------------------------------------
    |
    | Overseas-first defaults: Google, GitHub, LinkedIn, X, Facebook.
    | Mainland China drivers (e.g. WeChat via socialiteproviders/weixin) can
    | be registered in providers once the corresponding package is installed.
    |
    */
    'enabled' => (bool) env('SOCIAL_AUTH_ENABLED', false),

    // Automatically register a new Customer when a verified OAuth email has no match.
    'auto_register' => (bool) env('SOCIAL_AUTH_AUTO_REGISTER', true),

    // Allow matching an existing password account strictly when the provider verifies the email.
    'link_verified_email' => (bool) env('SOCIAL_AUTH_LINK_VERIFIED_EMAIL', true),

    // Comma-separated override (e.g. "google,github"). Empty means all configured providers.
    'allowed_providers' => array_values(array_filter(array_map(
        static fn (string $value): string => strtolower(trim($value)),
        explode(',', (string) env('SOCIAL_AUTH_PROVIDERS', '')),
    ))),

    'providers' => [
        'google' => [
            'driver' => 'google',
            'label' => 'Google',
            'scopes' => ['openid', 'profile', 'email'],
            'stateless' => false,
            'region' => 'overseas',
            'config_key' => 'services.google',
        ],
        'github' => [
            'driver' => 'github',
            'label' => 'GitHub',
            'scopes' => ['user:email'],
            'stateless' => false,
            'region' => 'global',
            'config_key' => 'services.github',
            // Socialite GitHub driver fetches /user/emails and picks primary verified email without setting raw email_verified.
            'trust_verified_email' => true,
        ],
        'linkedin-openid' => [
            'driver' => 'linkedin-openid',
            'label' => 'LinkedIn',
            'scopes' => ['openid', 'profile', 'email'],
            'stateless' => false,
            'region' => 'overseas',
            'config_key' => 'services.linkedin-openid',
        ],
        'x' => [
            'driver' => 'x',
            'label' => 'X',
            'scopes' => ['users.read', 'tweet.read'],
            'stateless' => false,
            'region' => 'overseas',
            'config_key' => 'services.x',
        ],
        'facebook' => [
            'driver' => 'facebook',
            'label' => 'Facebook',
            'scopes' => ['email'],
            'stateless' => false,
            'region' => 'overseas',
            'config_key' => 'services.facebook',
        ],
    ],
];
