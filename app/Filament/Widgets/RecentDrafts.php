<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Cms\Articles\ArticleResource;
use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Cms\Products\CmsProductResource;
use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Landing\LandingPage;
use App\Support\AppModules;
use App\Support\SiteKind;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Throwable;

class RecentDrafts extends Widget
{
    protected string $view = 'filament.widgets.recent-drafts';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = FoundationConfig::authUser() ?? auth('admin')->user();
        if (! $user instanceof AdminUser) {
            return false;
        }
        if (! SiteKind::is(SiteKind::OFFICIAL) && ! SiteKind::is(SiteKind::LANDING)) {
            return false;
        }

        return (AppModules::enabled('cms') && $user->hasPermission('cms.view'))
            || (AppModules::enabled('landing') && $user->hasPermission('landing.view'));
    }

    /**
     * @return list<array{title: string, kind: string, url: string, updated: string}>
     */
    public function drafts(): array
    {
        $user = FoundationConfig::authUser() ?? auth('admin')->user();
        if (! $user instanceof AdminUser) {
            return [];
        }

        $items = [];
        if (AppModules::enabled('cms') && $user->hasPermission('cms.view')) {
            $this->push($items, CmsPage::class, (string) __('admin.nav.cms_pages'), CmsPageResource::class);
            $this->push($items, CmsArticle::class, (string) __('admin.nav.cms_articles'), ArticleResource::class);
            $this->push($items, CmsProduct::class, (string) __('admin.nav.cms_products'), CmsProductResource::class);
        }
        if (AppModules::enabled('landing') && $user->hasPermission('landing.view')) {
            $this->push($items, LandingPage::class, (string) __('admin.nav.landing_pages'), LandingPageResource::class);
        }

        usort($items, fn (array $a, array $b): int => strcmp($b['updated'], $a['updated']));

        return array_slice($items, 0, 8);
    }

    /**
     * @param  list<array{title: string, kind: string, url: string, updated: string}>  $items
     * @param  class-string  $model
     * @param  class-string  $resource
     */
    private function push(array &$items, string $model, string $kind, string $resource): void
    {
        if (! class_exists($model)) {
            return;
        }

        $table = (new $model)->getTable();
        if (! Schema::hasTable($table)) {
            return;
        }

        $rows = $model::query()->where('status', 'draft')->latest('updated_at')->limit(6)->get(['id', 'title', 'updated_at']);
        foreach ($rows as $row) {
            try {
                $url = $resource::getUrl('edit', ['record' => $row], panel: 'admin');
            } catch (Throwable) {
                continue;
            }
            $items[] = [
                'title' => (string) ($row->title ?? ''),
                'kind' => $kind,
                'url' => (string) $url,
                'updated' => (string) (optional($row->updated_at)->format('Y-m-d H:i') ?? ''),
            ];
        }
    }
}
