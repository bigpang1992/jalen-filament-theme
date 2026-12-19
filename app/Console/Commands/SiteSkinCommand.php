<?php

namespace App\Console\Commands;

use App\Support\FrontSkin;
use App\Support\FrontTemplates;
use Illuminate\Console\Command;

class SiteSkinCommand extends Command
{
    protected $signature = 'jalen:site-skin {slug? : 皮肤 slug，传 none 清除}';

    protected $description = '查看或切换前台皮肤';

    public function handle(): int
    {
        $slug = $this->argument('slug');

        if (! is_string($slug) || $slug === '') {
            $this->info('当前皮肤：'.(FrontSkin::currentSlug() ?: '未设置'));
            $this->line('可用：'.implode(', ', array_column(FrontTemplates::all(), 'slug')));

            return self::SUCCESS;
        }

        if (in_array($slug, ['none', 'clear', '-'], true)) {
            FrontSkin::clear();
            $this->info('已清除前台皮肤。');

            return self::SUCCESS;
        }

        if (FrontTemplates::find($slug) === null) {
            $this->error('未知皮肤：'.$slug);

            return self::FAILURE;
        }

        FrontSkin::apply($slug);
        $this->info('已应用皮肤：'.$slug);

        return self::SUCCESS;
    }
}
