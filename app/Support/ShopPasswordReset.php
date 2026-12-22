<?php

namespace App\Support;

use App\Mail\ShopPasswordResetMail;
use App\Models\Shop\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * 正式路径：一次性邮件重置链接。
 * 演示路径：local（或 SHOP_PASSWORD_RESET=demo）仍允许前台直接设新密码，并标明试用。
 */
final class ShopPasswordReset
{
    public const TABLE = 'shop_password_reset_tokens';

    public static function usesDemoForm(): bool
    {
        if (! SiteKind::is(SiteKind::SHOP)) {
            return false;
        }

        // 公网与 production 一律走邮件重置；testing 保留给自动化，local 才允许演示表单。
        if (app()->environment('production') || ! app()->environment(['local', 'testing'])) {
            return false;
        }

        $mode = (string) config('jalen-site.shop_password_reset', 'auto');
        if ($mode === 'demo') {
            return true;
        }
        if ($mode === 'email') {
            return false;
        }

        return app()->environment('local');
    }

    public static function sendLink(string $email): void
    {
        $customer = Customer::query()->where('email', $email)->first();
        if (! $customer || ! $customer->isMember()) {
            return;
        }

        $plain = Str::random(64);
        DB::table(self::TABLE)->where('email', $email)->delete();
        DB::table(self::TABLE)->insert([
            'email' => $email,
            'token' => hash('sha256', $plain),
            'created_at' => now(),
        ]);

        Mail::to($email)->queue(new ShopPasswordResetMail($email, $plain));
    }

    public static function consume(string $email, string $token, string $password): bool
    {
        $row = DB::table(self::TABLE)->where('email', $email)->first();
        if (! $row || ! hash_equals((string) $row->token, hash('sha256', $token))) {
            return false;
        }

        $created = $row->created_at ? strtotime((string) $row->created_at) : false;
        if ($created === false || $created < now()->subHour()->getTimestamp()) {
            DB::table(self::TABLE)->where('email', $email)->delete();

            return false;
        }

        $customer = Customer::query()->where('email', $email)->first();
        if (! $customer || ! $customer->isMember()) {
            return false;
        }

        $customer->forceFill(['password' => $password])->save();
        DB::table(self::TABLE)->where('email', $email)->delete();

        return true;
    }
}
