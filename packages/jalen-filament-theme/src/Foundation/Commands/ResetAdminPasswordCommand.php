<?php

namespace Jalen\FilamentTheme\Foundation\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Security\InitialPasswordGate;

/**
 * 忘记口令 / 交付改密：php artisan jalen:admin:reset-password admin
 * 不带 --password 时生成 20 位随机强口令并只在终端打印一次。
 */
class ResetAdminPasswordCommand extends Command
{
    protected $signature = 'jalen:admin:reset-password
        {username? : 管理员用户名，默认 jalen-foundation.admin_username}
        {--password= : 指定新口令（会留在 shell 历史，慎用）}
        {--disable-mfa : 同时清除该账号的 TOTP 绑定（丢手机且无恢复码时）}';

    protected $description = '重置后台管理员口令（可选清除两步验证）';

    public function handle(): int
    {
        $username = (string) ($this->argument('username') ?: config('jalen-foundation.admin_username', 'admin'));
        $user = AdminUser::query()->where('username', $username)->first();

        if (! $user instanceof AdminUser) {
            $this->error("管理员 {$username} 不存在。");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?? '');
        $generated = $password === '';

        if ($generated) {
            $password = Str::password(20);
        }

        if (mb_strlen($password) < 8) {
            $this->error('口令至少 8 位。');

            return self::FAILURE;
        }

        $user->password = $password;
        $user->remember_token = Str::random(60);

        if ($this->option('disable-mfa')) {
            $user->app_authentication_secret = null;
            $user->app_authentication_recovery_codes = null;
        }

        $user->save();

        $this->info("已重置 {$username} 的口令。");

        if ($generated) {
            $this->line('新口令（只显示这一次）：'.$password);
        }

        if (InitialPasswordGate::matches($user)) {
            $this->warn('新口令与开箱初始口令相同，生产环境会被强制改密。');
        }

        if ($this->option('disable-mfa')) {
            $this->warn('已清除该账号的两步验证绑定，请登录后重新绑定。');
        }

        return self::SUCCESS;
    }
}
