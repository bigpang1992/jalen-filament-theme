<?php

namespace Jalen\FilamentTheme\Foundation\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Support\ProductionGuard;
use Jalen\FilamentTheme\Security\InitialPasswordGate;
use Jalen\FilamentTheme\Support\EnsuresPublicAssets;
use Throwable;

/**
 * 上线前自检：演示密钥 / 调试开关 / 默认后台路径 / 初始口令 / 运行环境。
 * production 下安全项为 FAIL（退出码 1），其它环境为 WARN。
 */
class DoctorCommand extends Command
{
    protected $signature = 'jalen:doctor {--strict : 非 production 也把安全项当 FAIL}';

    protected $description = '检查演示配置残留与运行环境（上线前必跑）';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(): int
    {
        $strict = app()->environment('production') || (bool) $this->option('strict');
        $this->rows = [];
        $this->collect($strict);

        $this->table(['检查项', '结果', '说明'], $this->rows);

        $failed = count(array_filter($this->rows, fn (array $row): bool => $row[1] === 'FAIL'));
        $warned = count(array_filter($this->rows, fn (array $row): bool => $row[1] === 'WARN'));

        if ($failed > 0) {
            $this->error("FAIL {$failed} 项，WARN {$warned} 项。");

            return self::FAILURE;
        }

        $this->info("通过（WARN {$warned} 项）。");

        return self::SUCCESS;
    }

    /**
     * 与命令相同的检查项，供运维页只读展示。不写 .env。
     *
     * @return list<array{label: string, status: string, detail: string}>
     */
    public function snapshot(bool $strict): array
    {
        $this->rows = [];
        $this->collect($strict);

        return array_map(
            fn (array $row): array => [
                'label' => $row[0],
                'status' => $row[1],
                'detail' => $row[2],
            ],
            $this->rows,
        );
    }

    private function collect(bool $strict): void
    {
        $security = $strict ? 'FAIL' : 'WARN';

        $this->check(
            'APP_KEY',
            ! ProductionGuard::usesDemoAppKey(),
            '已更换',
            $security,
            '为空或仍是仓库演示值 → php artisan key:generate --force',
        );

        $this->check(
            'APP_DEBUG',
            ! (bool) config('app.debug') || ! app()->environment('production'),
            config('app.debug') ? '开启（非 production 可接受）' : '关闭',
            'FAIL',
            'production 下必须 APP_DEBUG=false',
        );

        $adminPath = trim((string) config('jalen-foundation.admin_path'), '/');
        $this->check(
            'ADMIN_PATH',
            ! in_array($adminPath, ['', 'admin', 'j7p3w8'], true),
            '/'.$adminPath,
            $security,
            '/'.$adminPath.' 为公开默认值 → .env 改 ADMIN_PATH',
        );

        $mailer = (string) config('mail.default');
        $mailBad = $mailer === 'log' && (app()->environment('production') || (bool) $this->option('strict'));
        $this->check(
            'MAIL_MAILER',
            ! $mailBad,
            $mailer,
            $security,
            'production 下 MAIL_MAILER=log，线索与订单邮件不会送达',
        );

        $this->checkInitialPassword($security);

        if (class_exists(\App\Support\FrontDoctorChecks::class)) {
            try {
                \App\Support\FrontDoctorChecks::append($this, $security);
            } catch (Throwable $e) {
                $this->rows[] = ['演示会员口令', 'WARN', '跳过：'.class_basename($e)];
            }
        }

        $this->check(
            'CAPTCHA',
            ! (bool) config('captcha.disable', false) || ! app()->environment('production'),
            config('captcha.disable') ? '已关闭' : '开启',
            'WARN',
            'production 下 CAPTCHA_DISABLE=true',
        );

        $this->check(
            'storage:link',
            self::storageLinked(),
            'public/storage 存在',
            'WARN',
            '缺少 public/storage → php artisan storage:link',
        );

        $this->check(
            'ext-gd',
            extension_loaded('gd'),
            'gd '.(extension_loaded('gd') ? (string) phpversion('gd') : ''),
            'FAIL',
            '未启用 gd，图片压缩 / 验证码不可用',
        );

        foreach (['storage', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $relative) {
            $dir = base_path($relative);
            $this->check(
                '可写 '.$relative,
                is_dir($dir) && is_writable($dir),
                '可写',
                'FAIL',
                '不存在或不可写',
            );
        }

        $assetIssues = EnsuresPublicAssets::mismatches();
        $this->check(
            '静态资源',
            $assetIssues === [],
            '与包内一致',
            'WARN',
            count($assetIssues).' 处不一致 → php artisan vendor:publish --tag=jalen-assets --force',
        );
    }

    private function checkInitialPassword(string $level): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->rows[] = ['数据库', 'FAIL', '无法连接：'.class_basename($e)];

            return;
        }

        $this->rows[] = ['数据库', 'OK', DB::connection()->getDriverName()];

        if (! Schema::hasTable('admin_users')) {
            $this->rows[] = ['初始口令', 'WARN', 'admin_users 表不存在 → php artisan migrate'];

            return;
        }

        $offenders = AdminUser::query()->get()
            ->filter(fn (AdminUser $user): bool => InitialPasswordGate::matches($user))
            ->pluck('username')
            ->all();

        $this->check(
            '初始口令',
            $offenders === [],
            '无账号使用开箱口令',
            $level,
            implode(', ', $offenders).' 仍为开箱口令 → php artisan jalen:admin:reset-password',
        );
    }

    private static function storageLinked(): bool
    {
        $path = public_path('storage');

        // Windows 目录联接上 is_link/is_dir 可能都为 false，但路径实际可用。
        return is_link($path) || is_dir($path) || file_exists($path);
    }

    public function report(string $label, bool $ok, string $okDetail, string $failLevel, string $failDetail): void
    {
        $this->check($label, $ok, $okDetail, $failLevel, $failDetail);
    }

    private function check(string $label, bool $ok, string $okDetail, string $failLevel, string $failDetail): void
    {
        $this->rows[] = $ok ? [$label, 'OK', $okDetail] : [$label, $failLevel, $failDetail];
    }
}
