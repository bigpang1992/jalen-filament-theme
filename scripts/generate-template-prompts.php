<?php

declare(strict_types=1);

use App\Support\FrontTemplates;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dir = resource_path('ai-prompts');
if (! is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$common = <<<'MD'
硬约束（本仓必须遵守）：
- 视图放 resources/views/front/（可改 home 或新建页并挂 routes/web.php）
- 样式写本地 public/css/front.css、public/css/front-templates.css 或官网皮肤 public/css/front-corp.css，类名 jf- 前缀
- 遵守 CSP：禁止 Tailwind CDN、Google Fonts、未授权外链 CSS/JS；脚本仅 public/js/ 自托管
- 品牌用 SiteSetting / $siteName，不要写死「Jalen Admin」；内容管理入口用 config('jalen-foundation.admin_path')
- 能进包的进 packages/jalen-filament-theme，项目壳（品牌、本站页、路由）留 app/ / resources/views/front/ / .env
- 需要可运营内容时挂 Filament Resource 或站点设置；图片上传用主题 ImageUpload + AdminUpload::applyImageLimits
- 最小 diff；不要大重构后台；不要 git commit（除非我要求）

验收：
- curl 相关页面与 CSS 为 200
- HTML 不含未授权 CDN 引用（无 Tailwind / Google Fonts 外链标签）
- 浏览器确认有布局样式
- 触及 PHP：php -l（PHP 8.3+）
MD;

foreach (FrontTemplates::every() as $t) {
    $slug = (string) $t['slug'];
    $body = '先遵循本仓「AI 快速开发」三步工作流：选模板 → 复制提示词 → 本地验收 / 内容管理改品牌（入口 /ai）。'."\n";
    $body .= '你在仓库 jalen-filament-theme（Laravel 12 + Filament 5 Starter）工作。'."\n";
    $body .= '请基于预览 /templates/'.$slug.' ，把公共前台改成「'.$t['industry'].'」场景下「'.$t['style'].'」风格的站点。'."\n";
    $body .= '参考标题：'.$t['title'].'。定位：'.$t['summary']."\n\n";
    $body .= '风格要求：保持预览中的色板/排版节奏（tone='.$t['tone'].'，layout='.$t['layout'].'），文案按我的真实品牌与业务重写，不要照搬占位句。'."\n\n";
    $body .= $common."\n";
    file_put_contents($dir.DIRECTORY_SEPARATOR.$slug.'.md', $body);
    echo $slug.PHP_EOL;
}

echo 'count='.count(FrontTemplates::every()).PHP_EOL;
