<?php

namespace App\Console\Commands;

use App\Support\AppModules;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Console\Command;

class SiteKindCommand extends Command
{
    protected $signature = 'jalen:site-kind {kind? : starter|official|landing|shop|forum_shop} {--no-seed : 切换后不写入演示内容}';

    protected $description = '查看或切换站点类型（演示底座 / 官网 / 落地页 / 电商 / 论坛商城）';

    public function handle(): int
    {
        $kind = $this->argument('kind');

        if (! is_string($kind) || $kind === '') {
            $this->info('当前站点类型：'.SiteKind::current().'（'.SiteKind::label().'）');
            $this->line('已启用模块：'.(implode(', ', AppModules::enabledList()) ?: '无'));
            $this->line('当前皮肤：'.(SiteRuntime::skin() ?: '未设置'));
            $this->line('可切换：'.implode(', ', SiteKind::implemented()));

            return self::SUCCESS;
        }

        $kind = strtolower(trim($kind));
        if (! in_array($kind, SiteKind::implemented(), true)) {
            $this->error('不支持的站点类型。可选：'.implode(', ', SiteKind::implemented()));

            return self::FAILURE;
        }

        SiteRuntime::setKind($kind, ! $this->option('no-seed'));
        $this->info('已切换为 '.$kind.'（'.SiteKind::label($kind).'）');
        $this->line('已启用模块：'.(implode(', ', AppModules::enabledList()) ?: '无'));
        $this->line('当前皮肤：'.(SiteRuntime::skin() ?: '未设置'));

        return self::SUCCESS;
    }
}
