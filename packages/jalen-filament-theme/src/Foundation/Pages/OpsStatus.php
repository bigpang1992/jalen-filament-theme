<?php

namespace Jalen\FilamentTheme\Foundation\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;
use Jalen\FilamentTheme\Foundation\Concerns\TranslatesAdminPageLabels;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Throwable;

/**
 * 只读运维状态：运行环境、队列积压 / 失败任务、计划任务清单。权限 ops.view。
 */
class OpsStatus extends Page
{
    use TranslatesAdminPageLabels;

    protected static string $adminLabelKey = 'ops_status';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $slug = 'ops-status';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'jalen-filament-theme::foundation.pages.ops-status';

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        $actions = [];

        if (class_exists(\Laravel\Pulse\PulseServiceProvider::class) && (bool) config('pulse.enabled', false)) {
            $actions[] = Action::make('open_pulse')
                ->label('Pulse 性能监控')
                ->icon(Heroicon::OutlinedChartBarSquare)
                ->url(url('/'.ltrim((string) config('pulse.path', 'pulse'), '/')), shouldOpenInNewTab: true);
        }

        if (app()->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $actions[] = Action::make('open_telescope')
                ->label('Telescope 调试面板')
                ->icon(Heroicon::OutlinedBugAnt)
                ->color('gray')
                ->url(url('/'.ltrim((string) config('telescope.path', 'telescope'), '/')), shouldOpenInNewTab: true);
        }

        return $actions;
    }

    public static function canAccess(): bool
    {
        $user = FoundationConfig::authUser();

        return $user instanceof AdminUser && $user->hasPermission('ops.view');
    }

    /**
     * jalen:doctor 的只读结果。不提供改 .env。
     *
     * @return list<array{label: string, status: string, detail: string}>
     */
    public function doctorRows(): array
    {
        return Cache::remember('ops:doctor_rows:'.app()->environment(), now()->addMinutes(5), function (): array {
            try {
                return (new DoctorCommand)->snapshot(app()->environment('production'));
            } catch (Throwable $e) {
                return [[
                    'label' => 'jalen:doctor',
                    'status' => 'FAIL',
                    'detail' => class_basename($e),
                ]];
            }
        });
    }

    /** @return list<array{label: string, value: string}> */
    public function environmentRows(): array
    {
        $t = fn (string $key): string => __('jalen-filament-theme::foundation.ops.'.$key);

        return [
            ['label' => 'PHP', 'value' => PHP_VERSION],
            ['label' => 'Laravel', 'value' => app()->version()],
            ['label' => 'APP_ENV', 'value' => (string) app()->environment()],
            ['label' => $t('debug'), 'value' => config('app.debug') ? $t('on') : $t('off')],
            ['label' => $t('maintenance'), 'value' => app()->isDownForMaintenance() ? $t('on') : $t('off')],
            ['label' => $t('cache_driver'), 'value' => (string) config('cache.default')],
            ['label' => $t('session_driver'), 'value' => (string) config('session.driver')],
            ['label' => $t('queue_connection'), 'value' => (string) config('queue.default')],
            ['label' => $t('config_cached'), 'value' => app()->configurationIsCached() ? $t('on') : $t('off')],
            ['label' => $t('routes_cached'), 'value' => app()->routesAreCached() ? $t('on') : $t('off')],
        ];
    }

    /** @return array{pending: int|null, failed: int|null} null = 表不存在或非 database 队列 */
    public function queueCounts(): array
    {
        $jobsTable = (string) config('queue.connections.database.table', 'jobs');
        $usesDatabase = config('queue.connections.'.config('queue.default').'.driver') === 'database';

        return [
            'pending' => $usesDatabase ? $this->countReadyJobs($jobsTable) : null,
            'failed' => $this->countTable($this->failedTable()),
        ];
    }

    /** @return list<array{id: string, queue: string, failed_at: string, error: string}> */
    public function recentFailedJobs(): array
    {
        $table = $this->failedTable();

        try {
            if (! Schema::hasTable($table)) {
                return [];
            }

            return DB::table($table)
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'uuid', 'queue', 'failed_at', 'exception'])
                ->map(fn (object $row): array => [
                    'id' => (string) ($row->uuid ?? $row->id),
                    'queue' => (string) $row->queue,
                    'failed_at' => (string) $row->failed_at,
                    'error' => Str::limit(strtok((string) $row->exception, "\n") ?: '', 200),
                ])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** schedule:list 的原样输出（计划任务定义在 routes/console.php，Web 请求里只能借 Artisan 加载） */
    public function scheduleList(): string
    {
        try {
            Artisan::call('schedule:list');

            return trim(Artisan::output());
        } catch (Throwable $e) {
            return class_basename($e);
        }
    }

    private function failedTable(): string
    {
        return (string) config('queue.failed.table', 'failed_jobs');
    }

    private function countTable(string $table): ?int
    {
        try {
            return Schema::hasTable($table) ? DB::table($table)->count() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function countReadyJobs(string $table): ?int
    {
        try {
            if (! Schema::hasTable($table)) {
                return null;
            }

            return DB::table($table)
                ->whereNull('reserved_at')
                ->where('available_at', '<=', now()->getTimestamp())
                ->count();
        } catch (Throwable) {
            return null;
        }
    }
}
