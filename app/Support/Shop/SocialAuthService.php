<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Exceptions\SocialAuthException;
use App\Models\Shop\Customer;
use App\Models\Shop\CustomerSocialAccount;
use App\Support\Forum\ForumProfiles;
use App\Support\ShopCouponBook;
use App\Support\TableExists;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

/**
 * 第三方 OAuth 登录与账号绑定服务（基于 Laravel Socialite）。
 * 优先覆盖海外主流渠道，同时支持按配置扩展国内渠道驱动。
 */
final class SocialAuthService
{
    public static function isEnabled(): bool
    {
        return (bool) config('social-auth.enabled', false)
            && self::enabledProviders() !== [];
    }

    /**
     * @return array<string, array{key: string, driver: string, label: string, region: string, config_key: string, scopes: list<string>, stateless: bool, trust_verified_email: bool}>
     */
    public static function enabledProviders(): array
    {
        if (! (bool) config('social-auth.enabled', false)) {
            return [];
        }

        $allowed = (array) config('social-auth.allowed_providers', []);
        $providers = (array) config('social-auth.providers', []);
        $result = [];

        foreach ($providers as $key => $meta) {
            $key = strtolower((string) $key);
            if ($allowed !== [] && ! in_array($key, $allowed, true)) {
                continue;
            }
            $meta = (array) $meta;
            $configKey = (string) ($meta['config_key'] ?? 'services.'.$key);
            $clientId = trim((string) config($configKey.'.client_id', ''));
            $clientSecret = trim((string) config($configKey.'.client_secret', ''));
            if ($clientId === '' || $clientSecret === '') {
                continue;
            }

            $result[$key] = [
                'key' => $key,
                'driver' => (string) ($meta['driver'] ?? $key),
                'label' => (string) ($meta['label'] ?? Str::headline($key)),
                'region' => (string) ($meta['region'] ?? 'global'),
                'config_key' => $configKey,
                'scopes' => array_values(array_map('strval', (array) ($meta['scopes'] ?? []))),
                'stateless' => (bool) ($meta['stateless'] ?? false),
                'trust_verified_email' => (bool) ($meta['trust_verified_email'] ?? false),
            ];
        }

        return $result;
    }

    /**
     * @return array{key: string, driver: string, label: string, region: string, config_key: string, scopes: list<string>, stateless: bool, trust_verified_email: bool}|null
     */
    public static function findProvider(string $provider): ?array
    {
        return self::enabledProviders()[strtolower(trim($provider))] ?? null;
    }

    public static function makeDriver(string $provider): Provider
    {
        $meta = self::findProvider($provider);
        if ($meta === null) {
            throw new SocialAuthException('social_provider_disabled', 404, 'front.shop.social_error_failed');
        }

        $driver = Socialite::driver($meta['driver']);
        if ($meta['scopes'] !== [] && method_exists($driver, 'scopes')) {
            $driver->scopes($meta['scopes']);
        }

        $redirect = trim((string) config($meta['config_key'].'.redirect', ''));
        if ($redirect === '' && method_exists($driver, 'redirectUrl')) {
            // 默认回调保持无语言前缀，确保与 OAuth 控制台登记的单一回调地址一致。
            $driver->redirectUrl(url('/auth/'.$meta['key'].'/callback'));
        }

        return $driver;
    }

    public static function resolveUser(string $provider): SocialiteUser
    {
        $meta = self::findProvider($provider);
        if ($meta === null) {
            throw new SocialAuthException('social_provider_disabled', 404, 'front.shop.social_error_failed');
        }

        $driver = self::makeDriver($provider);
        if ($meta['stateless'] && method_exists($driver, 'stateless')) {
            return $driver->stateless()->user();
        }

        return $driver->user();
    }

    /**
     * 将第三方身份绑定到已登录会员，或登录/自动注册会员。
     * 安全红线：未验证邮箱绝不自动合并到已有密码账号。
     *
     * @return array{customer: Customer, created: bool, linked: bool, gifted: int}
     */
    public static function handleCallback(string $provider, SocialiteUser $socialUser, ?Customer $actingMember = null): array
    {
        $provider = strtolower(trim($provider));
        $providerId = trim((string) $socialUser->getId());
        if ($providerId === '') {
            throw new SocialAuthException('social_provider_user_id_missing', 422, 'front.shop.social_error_failed');
        }

        $meta = self::findProvider($provider);
        $trustVerifiedEmail = $meta !== null
            ? $meta['trust_verified_email']
            : (bool) config('social-auth.providers.'.$provider.'.trust_verified_email', false);
        $email = self::normalizeEmail($socialUser->getEmail());
        $emailVerified = self::isEmailVerified($socialUser, $trustVerifiedEmail);
        $name = self::resolveName($socialUser, $email, $provider);
        $avatar = self::resolveAvatar($socialUser->getAvatar());

        return DB::transaction(function () use ($provider, $providerId, $email, $emailVerified, $name, $avatar, $actingMember): array {
            $existing = CustomerSocialAccount::query()
                ->where('provider', $provider)
                ->where('provider_id', $providerId)
                ->lockForUpdate()
                ->first();

            if ($actingMember instanceof Customer) {
                if ($existing !== null && (int) $existing->customer_id !== (int) $actingMember->id) {
                    throw new SocialAuthException('social_already_linked', 409, 'front.shop.social_error_already_linked');
                }
                self::upsertLink($actingMember, $provider, $providerId, $email, $name, $avatar, $existing !== null && is_array($existing->meta) ? $existing->meta : []);

                return ['customer' => $actingMember, 'created' => false, 'linked' => true, 'gifted' => 0];
            }

            if ($existing !== null) {
                $customer = Customer::withTrashed()->find($existing->customer_id);
                if (! $customer instanceof Customer) {
                    throw new SocialAuthException('social_account_orphaned', 409, 'front.shop.social_error_failed');
                }
                if ($customer->trashed()) {
                    throw new SocialAuthException('social_account_deleted', 403, 'front.shop.social_error_account_deleted');
                }
                self::upsertLink($customer, $provider, $providerId, $email, $name, $avatar, $existing->meta ?? []);

                return ['customer' => $customer, 'created' => false, 'linked' => false, 'gifted' => 0];
            }

            $matchedByEmail = $email !== null
                ? Customer::withTrashed()->where('email', $email)->lockForUpdate()->first()
                : null;

            if ($matchedByEmail instanceof Customer && $matchedByEmail->trashed()) {
                throw new SocialAuthException('social_account_deleted', 403, 'front.shop.social_error_account_deleted');
            }

            if ($matchedByEmail instanceof Customer && $emailVerified && (bool) config('social-auth.link_verified_email', true)) {
                if (! $matchedByEmail->hasVerifiedEmail()) {
                    $matchedByEmail->markEmailAsVerified();
                }
                self::upsertLink($matchedByEmail, $provider, $providerId, $email, $name, $avatar, ['auto_linked_verified_email' => true]);

                return ['customer' => $matchedByEmail, 'created' => false, 'linked' => true, 'gifted' => 0];
            }

            if (! (bool) config('social-auth.auto_register', true)) {
                throw new SocialAuthException('social_registration_disabled', 403, 'front.shop.social_error_register_disabled');
            }

            if ($email === null) {
                throw new SocialAuthException('social_email_required', 422, 'front.shop.social_error_email_required');
            }

            if ($matchedByEmail instanceof Customer) {
                throw new SocialAuthException('social_email_unverified', 422, 'front.shop.social_error_email_unverified');
            }

            $customer = ShopRegistration::create([
                'name' => $name,
                'email' => $email,
                'phone' => null,
                'password' => Str::random(48),
            ]);
            if ($emailVerified) {
                $customer->markEmailAsVerified();
            }
            if (TableExists::has('forum_profiles')) {
                ForumProfiles::for($customer);
            }
            $gifted = ShopCouponBook::giftOnRegister($customer);

            self::upsertLink($customer, $provider, $providerId, $email, $name, $avatar, ['password_unset' => true]);

            return ['customer' => $customer, 'created' => true, 'linked' => true, 'gifted' => $gifted];
        });
    }

    public static function canUnlink(Customer $customer, string $provider): bool
    {
        $provider = strtolower(trim($provider));
        $accounts = $customer->socialAccounts()->get();
        if (! $accounts->contains('provider', $provider)) {
            return false;
        }
        if ($accounts->count() > 1) {
            return true;
        }

        return ! self::isSocialOnly($customer);
    }

    public static function unlink(Customer $customer, string $provider): bool
    {
        $provider = strtolower(trim($provider));
        if (! self::canUnlink($customer, $provider)) {
            return false;
        }

        return $customer->socialAccounts()->where('provider', $provider)->delete() > 0;
    }

    public static function isSocialOnly(Customer $customer): bool
    {
        return $customer->socialAccounts()->get()->contains(
            static fn (CustomerSocialAccount $account): bool => (bool) ($account->meta['password_unset'] ?? false)
        );
    }

    public static function markPasswordSet(Customer $customer): void
    {
        if (! TableExists::has('customer_social_accounts')) {
            return;
        }
        $accounts = $customer->socialAccounts()->get();
        foreach ($accounts as $account) {
            $meta = is_array($account->meta) ? $account->meta : [];
            if (! ($meta['password_unset'] ?? false)) {
                continue;
            }
            unset($meta['password_unset']);
            $account->forceFill(['meta' => $meta])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $existingMeta
     */
    private static function upsertLink(
        Customer $customer,
        string $provider,
        string $providerId,
        ?string $email,
        string $name,
        ?string $avatar,
        array $existingMeta,
    ): CustomerSocialAccount {
        return CustomerSocialAccount::query()->updateOrCreate(
            ['customer_id' => $customer->id, 'provider' => $provider],
            [
                'provider_id' => $providerId,
                'email' => $email,
                'name' => $name,
                'avatar' => $avatar,
                'meta' => $existingMeta,
                'linked_at' => now(),
            ],
        );
    }

    private static function normalizeEmail(?string $email): ?string
    {
        $normalized = strtolower(trim((string) $email));

        return filter_var($normalized, FILTER_VALIDATE_EMAIL) ? mb_substr($normalized, 0, 191) : null;
    }

    private static function isEmailVerified(SocialiteUser $socialUser, bool $trustVerifiedEmail): bool
    {
        $raw = method_exists($socialUser, 'getRaw') ? $socialUser->getRaw() : [];
        if (is_array($raw)) {
            if (array_key_exists('email_verified', $raw)) {
                return filter_var($raw['email_verified'], FILTER_VALIDATE_BOOLEAN);
            }
            if (array_key_exists('verified_email', $raw)) {
                return filter_var($raw['verified_email'], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $trustVerifiedEmail;
    }

    private static function resolveName(SocialiteUser $socialUser, ?string $email, string $provider): string
    {
        $candidate = trim((string) ($socialUser->getName() ?: $socialUser->getNickname() ?: ''));
        if ($candidate !== '') {
            return mb_substr($candidate, 0, 80);
        }
        if ($email !== null) {
            return mb_substr((string) Str::before($email, '@'), 0, 80);
        }

        return Str::headline($provider).' User';
    }

    private static function resolveAvatar(?string $avatar): ?string
    {
        $url = trim((string) $avatar);
        if ($url === '' || ! str_starts_with($url, 'https://')) {
            return null;
        }

        return mb_substr($url, 0, 500);
    }
}
