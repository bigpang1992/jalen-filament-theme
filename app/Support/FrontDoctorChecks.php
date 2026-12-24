<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;

/** 宿主侧上线检查：演示会员默认口令。由 AppServiceProvider 挂到 jalen-foundation.doctor_append。 */
final class FrontDoctorChecks
{
    public static function append(DoctorCommand $doctor, string $level): void
    {
        if (! AppModules::enabled('shop') || ! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'password')) {
            return;
        }

        $hash = DB::table('customers')->where('email', ShopDemoAccount::EMAIL)->value('password');
        $still = is_string($hash) && $hash !== '' && Hash::check(ShopDemoAccount::PASSWORD, $hash);

        $doctor->report(
            '演示会员口令',
            ! $still,
            '无演示会员默认口令',
            $level,
            ShopDemoAccount::EMAIL.' 仍为开箱口令 '.ShopDemoAccount::PASSWORD,
        );
    }
}
