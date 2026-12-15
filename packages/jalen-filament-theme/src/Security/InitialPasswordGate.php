<?php

namespace Jalen\FilamentTheme\Security;

use Illuminate\Support\Facades\Hash;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\AdminCredentials;

/**
 * 判断当前管理员是否仍在使用开箱初始口令。
 *
 * 结果写入会话，避免每个请求都做 bcrypt。口令变更后由 AdminUser 清掉缓存。
 */
final class InitialPasswordGate
{
    public const SESSION_PENDING = 'jalen.initial_password_pending';

    public const SESSION_NOTIFIED = 'jalen.initial_password_notified';

    public static function enforced(): bool
    {
        return (bool) config('security.force_initial_password_change', false);
    }

    public static function pending(AdminUser $user): bool
    {
        if (session()->isStarted() && session()->has(self::SESSION_PENDING)) {
            return (bool) session(self::SESSION_PENDING);
        }

        $pending = self::matches($user);

        if (session()->isStarted()) {
            session([self::SESSION_PENDING => $pending]);
        }

        return $pending;
    }

    public static function matches(AdminUser $user): bool
    {
        $hash = (string) $user->getAuthPassword();

        if ($hash === '') {
            return false;
        }

        return Hash::check(AdminCredentials::INITIAL_PASSWORD, $hash);
    }

    public static function forget(): void
    {
        if (! session()->isStarted()) {
            return;
        }

        session()->forget([
            self::SESSION_PENDING,
            self::SESSION_NOTIFIED,
        ]);
    }
}
