<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * 交付业务项目前一次性移除商店 / 人力资源 / 项目 / 博客演示代码。
 * 默认只列清单；--force 才删除。已建的数据表不动（需要时自行 migrate:fresh 或手工 drop）。
 */
class DemoStripCommand extends Command
{
    protected $signature = 'jalen:demo:strip {--force : 实际删除（默认只列清单）}';

    protected $description = '列出 / 删除演示模块代码（商店、人力资源、项目、博客）';

    /** @var list<string> 相对项目根 */
    private const PATHS = [
        'app/Filament/Resources/Shop',
        'app/Filament/Resources/HR',
        'app/Filament/Resources/Blog',
        'app/Filament/Exports',
        'app/Filament/Imports',
        'app/Filament/Pages/ShopDashboard.php',
        'app/Filament/Pages/HrDashboard.php',
        'app/Filament/Concerns/GatesDemoDashboard.php',
        'app/Filament/Concerns/HasDemoResourceLabels.php',
        'app/Filament/Concerns/HasTranslatedRelationTitle.php',
        'app/Filament/DemoIconAlias.php',
        'app/Filament/Widgets',
        'app/Forms/Components/AddressForm.php',
        'app/Enums',
        'app/Models/Shop',
        'app/Models/HR',
        'app/Models/Blog',
        'app/Models/Address.php',
        'app/Models/Comment.php',
        'database/factories/Shop',
        'database/factories/HR',
        'database/factories/Blog',
        'database/factories/AddressFactory.php',
        'database/factories/CommentFactory.php',
        'database/seeders/DemoModulesSeeder.php',
        'resources/views/filament/widgets/features-overview.blade.php',
        'tests/Feature/Demo',
    ];

    /** @var list<string> 演示表迁移（文件名前缀） */
    private const MIGRATION_PREFIXES = [
        '2026_12_16_000008_', '2026_12_16_000009_', '2026_12_16_000010_', '2026_12_16_000011_',
        '2026_12_16_000012_', '2026_12_16_000013_', '2026_12_16_000014_', '2026_12_16_000015_',
        '2026_12_16_000016_', '2026_12_16_000017_', '2026_12_16_000018_', '2026_12_16_000019_',
        '2026_12_16_000020_', '2026_12_16_000021_', '2026_12_16_000022_', '2026_12_16_000030_',
        '2026_12_16_000031_', '2026_12_16_000032_', '2026_12_16_000033_', '2026_12_16_000034_',
        '2026_12_16_000035_', '2026_12_16_000036_', '2026_12_16_000037_', '2026_12_16_000100_',
    ];

    public function handle(): int
    {
        $targets = array_values(array_filter(
            [...self::PATHS, ...$this->demoMigrations()],
            fn (string $path): bool => File::exists(base_path($path)),
        ));

        if ($targets === []) {
            $this->info('没有可清理的演示代码。');

            return self::SUCCESS;
        }

        $this->table(['将删除'], array_map(fn (string $path): array => [$path], $targets));

        if (! $this->option('force')) {
            $this->warn('当前为预览。确认后执行：php artisan jalen:demo:strip --force');

            return self::SUCCESS;
        }

        foreach ($targets as $path) {
            $absolute = base_path($path);
            File::isDirectory($absolute) ? File::deleteDirectory($absolute) : File::delete($absolute);
        }

        $this->info('演示代码已删除（config 中 demo_modules 会因目录缺失自动视为关闭）。');
        $this->line('后续建议：');
        $this->line('  1. 删除 lang/*/admin.php 中 shop / hr / projects / blog 相关文案（可选）');
        $this->line('  2. 已建的演示表仍在库里：新库可 php artisan migrate:fresh，旧库按需手工 drop');
        $this->line('  3. composer dump-autoload && php artisan optimize:clear');

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function demoMigrations(): array
    {
        $files = File::glob(database_path('migrations/*.php')) ?: [];

        return array_values(array_map(
            fn (string $file): string => 'database/migrations/'.basename($file),
            array_filter($files, function (string $file): bool {
                foreach (self::MIGRATION_PREFIXES as $prefix) {
                    if (str_starts_with(basename($file), $prefix)) {
                        return true;
                    }
                }

                return false;
            }),
        ));
    }
}
