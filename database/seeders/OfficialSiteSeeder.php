<?php

namespace Database\Seeders;

use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsChannel;
use App\Models\Cms\CmsLink;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Cms\CmsProductCategory;
use App\Models\Cms\CmsProfile;
use App\Support\OfficialCatalog;
use App\Support\OfficialPlaceholder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;

class OfficialSiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureCatalog();
    }

    private function ensureCatalog(): void
    {
        if (! Schema::hasTable('cms_pages') || ! Schema::hasTable('cms_products')) {
            return;
        }

        $this->ensureSite();
        $this->ensureProfile();
        $this->ensureChannels();
        $this->ensurePages();
        $this->ensureArticles();
        $this->ensureCases();
        $this->ensureLinks();
        $this->ensureProducts();
        $this->retireLegacyDemo();
    }

    private function ensureSite(): void
    {
        $site = SiteSetting::query()->first() ?? new SiteSetting();
        $data = OfficialCatalog::site();
        $site->site_name = $data['site_name'];
        $site->phone = $data['phone'];
        $site->email = $data['email'];
        if (Schema::hasColumn($site->getTable(), 'notify_email')) {
            $site->notify_email = $data['email'];
        }
        $site->contact_note = $data['contact_note'];
        $site->announcement = $data['announcement'] ?? '';
        $site->save();
    }

    private function ensureProfile(): void
    {
        $profile = CmsProfile::query()->first() ?? new CmsProfile();
        $profile->fill(OfficialCatalog::profile());
        $profile->save();
    }

    private function ensureChannels(): void
    {
        $i18n = OfficialCatalog::channelI18n();
        foreach (OfficialCatalog::channels() as $channel) {
            CmsChannel::query()->updateOrCreate(
                ['slug' => $channel['slug']],
                $channel + ['i18n' => $i18n[$channel['slug']] ?? []],
            );
        }
    }

    private function ensurePages(): void
    {
        foreach (OfficialCatalog::pages() as $page) {
            $cover = OfficialPlaceholder::pagePath((string) $page['slug']);
            CmsPage::query()->updateOrCreate(
                ['slug' => $page['slug']],
                $page + [
                    'status' => 'published',
                    'published_at' => now(),
                    'cover' => $cover,
                ],
            );
        }
    }

    private function ensureArticles(): void
    {
        foreach (OfficialCatalog::articles() as $i => $article) {
            CmsArticle::query()->updateOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'category' => $article['category'],
                    'excerpt' => $article['excerpt'],
                    'body' => '<p>'.$article['excerpt'].'</p><p>本文为官网演示新闻，正文为简短说明，可在后台继续编辑或下架。</p>',
                    'status' => 'published',
                    'sort' => $i + 1,
                    'published_at' => now()->subDays((int) $article['days']),
                    'seo_title' => $article['title'],
                    'seo_description' => $article['excerpt'],
                    'cover' => OfficialPlaceholder::articlePath((string) $article['slug']),
                ],
            );
        }
    }

    private function ensureCases(): void
    {
        foreach ([
            ['食品添加剂客户验厂接待', 'cafe-brand', '食品客户', '按约定路线参观公开区域，并核对规格资料。'],
            ['饲料原料供货说明', 'studio-folio', '饲料客户', '把包装、批次与索样流程写成可更新的说明。'],
            ['医药中间体资料对接', 'edu-site', '医药客户', '按用途提供目录与沟通窗口，不做夸大承诺。'],
        ] as $i => [$title, $slug, $client, $excerpt]) {
            CmsCase::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'client' => $client,
                    'excerpt' => $excerpt,
                    'body' => '<p>'.$excerpt.'</p><p>案例能力仍保留在后台，默认官网导航不突出该栏目。</p>',
                    'status' => 'published',
                    'sort' => $i + 1,
                    'published_at' => now(),
                ],
            );
        }
    }

    private function ensureLinks(): void
    {
        CmsLink::query()
            ->whereIn('title', ['合作伙伴示例', '行业资讯示例'])
            ->update(['is_visible' => false]);
    }

    private function ensureProducts(): void
    {
        if (! Schema::hasTable('cms_product_categories')) {
            return;
        }

        foreach (OfficialCatalog::categories() as $row) {
            CmsProductCategory::query()->updateOrCreate(
                ['slug' => $row['slug']],
                $row + ['is_visible' => true],
            );
        }

        $ids = CmsProductCategory::query()->pluck('id', 'slug');

        foreach (OfficialCatalog::products() as $row) {
            CmsProduct::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'title' => $row['title'],
                    'category_id' => $ids[$row['category']] ?? null,
                    'excerpt' => $row['excerpt'],
                    'body' => $row['body'],
                    'specs' => $row['specs'],
                    'status' => 'published',
                    'sort' => $row['sort'],
                    'published_at' => now(),
                    'is_featured' => $row['is_featured'],
                    'seo_title' => $row['title'],
                    'seo_description' => $row['excerpt'],
                    'cover' => OfficialPlaceholder::productPath((string) $row['slug']),
                ],
            );
        }
    }

    private function retireLegacyDemo(): void
    {
        CmsArticle::query()->whereIn('slug', ['open-day', 'channels-live', 'cases-open'])->update(['status' => 'draft']);
        CmsProduct::query()->whereIn('slug', ['atlas-unit', 'field-kit', 'care-plan', 'starter-pack'])->update(['status' => 'draft']);
        if (Schema::hasTable('cms_product_categories')) {
            CmsProductCategory::query()->whereIn('slug', ['line-main', 'line-support'])->update(['is_visible' => false]);
        }
    }
}
