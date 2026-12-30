<?php

declare(strict_types=1);

namespace App\Support\Forum;

use App\Models\Shop\Customer;
use App\Support\Feedback\FrontFields;
use App\Support\Shop\ShopRegistration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class ForumRegistration
{
    private const MAX_PER_HOUR = 5;

    public const HONEYPOT = FrontFields::HONEYPOT;

    /** 返回 null 表示该邮箱是游客记录，已发送认领邮件。 */
    public static function register(Request $request): ?Customer
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['nullable', 'string', 'regex:'.ForumProfiles::USERNAME_PATTERN, 'unique:forum_profiles,username'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:6', 'max:80'],
            'invite_code' => ['nullable', 'string', 'max:16'],
            self::HONEYPOT => ['nullable', 'prohibited'],
        ]);

        if (filled($data['username'] ?? null)) {
            ForumProfiles::assertUsernameAllowed($data['username']);
        }

        $limitKey = 'forum-register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($limitKey, self::MAX_PER_HOUR)) {
            ForumAccess::deny('register_throttled');
        }
        RateLimiter::hit($limitKey, 3600);

        $existing = ShopRegistration::find($data['email']);
        if ($existing?->isMember()) {
            throw ValidationException::withMessages(['email' => __('front.shop.email_taken')]);
        }
        if ($existing) {
            ShopRegistration::requestGuestClaim($existing);

            return null;
        }

        try {
            return DB::transaction(fn (): Customer => self::create($data));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('front.forum.error_register_conflict')]);
        }
    }

    /** @param  array<string, mixed>  $data */
    private static function create(array $data): Customer
    {
        $customer = ShopRegistration::create($data);
        ForumProfiles::for($customer, $data['username'] ?? null);

        return $customer;
    }
}
