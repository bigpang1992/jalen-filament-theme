<?php

namespace Jalen\FilamentTheme\Security;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Jalen\FilamentTheme\Support\Security;

class ConfigureRateLimiting
{
    public static function register(): void
    {
        RateLimiter::for('admin-login', function (Request $request) {
            $username = strtolower(trim((string) $request->input('data.username', $request->input('username', ''))));
            $ipLimit = max(1, (int) config('security.limits.admin_login_ip_per_minute', 5));
            $userLimit = max(1, (int) config('security.limits.admin_login_user_per_minute', 10));

            return [
                Limit::perMinute($ipLimit)->by('admin-login-ip:'.Security::clientIp($request)),
                Limit::perMinute($userLimit)->by('admin-login-user:'.sha1($username)),
            ];
        });

        // 通用登录限流（前台/API 可复用）
        RateLimiter::for('login', function (Request $request) {
            $limit = max(1, (int) config('security.limits.login_per_minute', 10));

            return Limit::perMinute($limit)->by('login:'.Security::clientIp($request));
        });

        // Livewire / FilePond 上传
        RateLimiter::for('upload', function (Request $request) {
            $limit = max(1, (int) config('security.limits.upload_per_minute', 30));
            $user = $request->user('admin') ?? $request->user();

            $key = $user
                ? 'upload-user:'.$user->getAuthIdentifier()
                : 'upload-ip:'.Security::clientIp($request);

            return Limit::perMinute($limit)->by($key);
        });

        // 公开只读接口
        RateLimiter::for('api-read', function (Request $request) {
            $limit = max(1, (int) config('security.limits.api_read_per_minute', 180));

            return Limit::perMinute($limit)->by('api-read:'.Security::clientIp($request));
        });
    }
}
