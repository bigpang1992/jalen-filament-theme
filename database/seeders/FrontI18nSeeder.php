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
use App\Models\Landing\LandingPage;
use App\Support\LandingDemo;
use App\Support\OfficialCatalog;
use App\Support\OfficialCatalogI18n;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class FrontI18nSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('cms_pages') || ! Schema::hasColumn('cms_pages', 'i18n')) {
            return;
        }

        $this->seedChannels();
        $this->seedPages();
        $this->seedArticles();
        $this->seedCases();
        $this->seedProductCategories();
        $this->seedProducts();
        $this->seedProfile();
        $this->seedLinks();
        $this->seedLanding();
    }

    private function seedChannels(): void
    {
        if (! Schema::hasTable('cms_channels')) {
            return;
        }

        foreach (OfficialCatalog::channelI18n() as $slug => $i18n) {
            CmsChannel::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedPages(): void
    {
        foreach (OfficialCatalogI18n::pages() as $slug => $i18n) {
            CmsPage::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedArticles(): void
    {
        foreach (OfficialCatalogI18n::articles() as $slug => $i18n) {
            CmsArticle::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedCases(): void
    {
        foreach (OfficialCatalogI18n::cases() as $slug => $i18n) {
            CmsCase::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProductCategories(): void
    {
        if (! Schema::hasTable('cms_product_categories') || ! Schema::hasColumn('cms_product_categories', 'i18n')) {
            return;
        }

        foreach (OfficialCatalogI18n::categories() as $slug => $i18n) {
            CmsProductCategory::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProducts(): void
    {
        if (! Schema::hasTable('cms_products') || ! Schema::hasColumn('cms_products', 'i18n')) {
            return;
        }

        foreach (OfficialCatalogI18n::products() as $slug => $i18n) {
            CmsProduct::query()->where('slug', $slug)->update(['i18n' => $i18n]);
        }
    }

    private function seedProfile(): void
    {
        $profile = CmsProfile::query()->first();
        if (! $profile) {
            return;
        }

        $profile->i18n = OfficialCatalogI18n::profile();
        $profile->save();
    }

    private function seedLinks(): void
    {
        $map = [
            '合作伙伴示例' => $this->titles('合作伙伴示例', '合作夥伴示例', 'Partner example', 'Ejemplo de socio', 'Exemple de partenaire', 'Partnerbeispiel', 'パートナー見本'),
            '行业资讯示例' => $this->titles('行业资讯示例', '行業資訊示例', 'Industry news example', 'Ejemplo de noticias', 'Exemple d’actus secteur', 'Branchennews-Beispiel', '業界ニュース見本'),
        ];

        foreach ($map as $title => $i18n) {
            CmsLink::query()->where('title', $title)->update(['i18n' => $i18n]);
        }
    }

    private function seedLanding(): void
    {
        if (! Schema::hasTable('landing_pages') || ! Schema::hasColumn('landing_pages', 'i18n')) {
            return;
        }

        foreach (['trial', 'event', 'visit'] as $slug) {
            LandingPage::query()->where('slug', $slug)->update(['i18n' => LandingDemo::i18n($slug)]);
        }
    }

    /**
     * @param  list<string>  $titles
     * @return array<string, array{title: string}>
     */
    private function titles(string $zh, string $tw, string $en, string $es, string $fr, string $de, string $ja): array
    {
        return [
            'zh_CN' => ['title' => $zh],
            'zh_TW' => ['title' => $tw],
            'en' => ['title' => $en],
            'es' => ['title' => $es],
            'fr' => ['title' => $fr],
            'de' => ['title' => $de],
            'ja' => ['title' => $ja],
        ];
    }
}
