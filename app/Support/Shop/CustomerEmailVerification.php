<?php

declare(strict_types=1);

namespace App\Support\Shop;

use App\Mail\CustomerVerifyEmailMail;
use App\Models\Shop\Customer;
use App\Support\FrontLocale;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/**
 * 商城/论坛会员邮箱认证服务（签名链接 + 队列发信 + 重发冷却）。
 */
final class CustomerEmailVerification
{
    public const EXPIRE_HOURS = 24;

    private const RESEND_COOLDOWN = 60;

    public static function send(Customer $customer, bool $respectCooldown = true): bool
    {
        $email = trim((string) $customer->email);
        if ($customer->hasVerifiedEmail() || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($respectCooldown) {
            $key = 'shop-email-verify:'.$customer->id;
            if (RateLimiter::tooManyAttempts($key, 1)) {
                return false;
            }
            RateLimiter::hit($key, self::RESEND_COOLDOWN);
        }

        $verifyUrl = self::signedUrl($customer);
        Mail::to($email)->queue(new CustomerVerifyEmailMail($email, $verifyUrl, self::EXPIRE_HOURS));

        return true;
    }

    public static function signedUrl(Customer $customer): string
    {
        return URL::temporarySignedRoute(
            'front.shop.email.verify',
            now()->addHours(self::EXPIRE_HOURS),
            [
                'locale' => FrontLocale::normalize(app()->getLocale()),
                'id' => $customer->getKey(),
                'hash' => sha1($customer->getEmailForVerification()),
            ],
        );
    }

    public static function verify(Customer $customer, string $hash): bool
    {
        $expected = sha1($customer->getEmailForVerification());
        if (! hash_equals($expected, strtolower(trim($hash)))) {
            return false;
        }

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
        }

        return true;
    }
}
