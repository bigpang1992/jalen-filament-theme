<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * 交付业务项目前一次性移除人力资源 / 项目 / 博客演示代码。
 * 商城代码被 shop 与 forum_shop 正式站点类型依赖，必须保留。
 * 默认只列清单；--force 才删除。已建的数据表不动（需要时自行 migrate:fresh 或手工 drop）。
 */
class DemoStripCommand extends Command
{
    protected $signature = 'jalen:demo:strip {--force : 实际删除（默认只列清单）}';

    protected $description = '列出 / 删除演示模块代码（人力资源、项目、博客），保留商城代码';

    /** @var list<string> 相对项目根 */
    private const PATHS = [
        'app/Filament/Resources/HR',
        'app/Filament/Resources/Blog',
        'app/Filament/Exports/Blog',
        'app/Filament/Imports/Blog',
        'app/Filament/Pages/HrDashboard.php',
        'app/Filament/Widgets/BudgetBurnRateChart.php',
        'app/Filament/Widgets/DepartmentLeaveLoadChart.php',
        'app/Filament/Widgets/FeaturesOverview.php',
        'app/Filament/Widgets/ProjectHealthChart.php',
        'app/Filament/Widgets/UtilizationRateChart.php',
        'app/Filament/Widgets/WorkforceInsightsStats.php',
        'app/Models/HR',
        'app/Models/Blog',
        'database/factories/HR',
        'database/factories/Blog',
        'database/seeders/DemoModulesSeeder.php',
        'resources/views/filament/widgets/features-overview.blade.php',
        'tests/Feature/Demo',
    ];

    /** @var list<string> 演示表迁移（文件名前缀） */
    private const MIGRATION_PREFIXES = [
        '2026_12_16_000008_', '2026_12_16_000009_', '2026_12_16_000010_', '2026_12_16_000030_',
        '2026_12_16_000031_', '2026_12_16_000032_', '2026_12_16_000033_', '2026_12_16_000034_',
        '2026_12_16_000035_', '2026_12_16_000036_', '2026_12_16_000037_',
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
        $this->line('  1. 删除 lang/*/admin.php 中 hr / projects / blog 相关文案（可选）');
        $this->line('  2. 已建的演示表仍在库里：新库可 php artisan migrate:fresh，旧库按需手工 drop');
        $this->line('  3. composer dump-autoload && php artisan optimize:clear');
        $this->line('  4. composer codemap（刷新 docs/ai/ 代码地图，移除已删演示路径）');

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
