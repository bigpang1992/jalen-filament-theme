<?php

declare(strict_types=1);

namespace App\Support\Landing;

use App\Contracts\TemplateTargetApplier;
use App\Models\Landing\LandingPage;
use App\Support\LandingDemo;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use App\Support\Templates\TemplateLocaleMap;
use Illuminate\Support\Facades\Schema;

final class LandingTemplateApplier implements TemplateTargetApplier
{
    public function supports(string $siteKind): bool
    {
        return $siteKind === SiteKind::LANDING;
    }

    public function apply(string $slug): void
    {
        if (! Schema::hasTable('landing_pages')) {
            return;
        }

        $byLocale = TemplateLocaleMap::localized($slug);
        $zh = $byLocale['zh_CN']['content'] ?? null;
        if (! is_array($zh)) {
            return;
        }

        $home = $this->landingHome();
        if ($home) {
            $this->writeLandingPage($home, $slug, $zh, $byLocale, true);
        }

        $companion = (string) ($zh['landing_slug'] ?? '');
        if ($companion !== '') {
            $page = LandingPage::query()->where('slug', $companion)->first();
            if ($page && (! $home || (int) $page->id !== (int) $home->id)) {
                $this->writeLandingPage($page, $slug, $zh, $byLocale, false);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $zh
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private function writeLandingPage(
        LandingPage $page,
        string $skin,
        array $zh,
        array $byLocale,
        bool $renameHome,
    ): void {
        $page->skin = $skin;
        if ($renameHome && isset($zh['title']) && is_string($zh['title']) && $zh['title'] !== '') {
            $page->title = $zh['title'];
            $page->seo_title = $zh['title'];
        }
        $hero = is_array($zh['hero'] ?? null) ? $zh['hero'] : [];
        $page->seo_description = (string) ($hero['lead'] ?? $page->seo_description);
        $page->blocks = LandingDemo::enrich($this->landingBlocks($zh), $skin);
        $page->i18n = TemplateLocaleMap::map($byLocale, function (array $row) use ($renameHome, $skin): array {
            $src = is_array($row['content'] ?? null) ? $row['content'] : [];
            $hero = is_array($src['hero'] ?? null) ? $src['hero'] : [];
            $payload = [
                'blocks' => LandingDemo::enrich($this->landingBlocks($src), $skin),
                'seo_description' => (string) ($hero['lead'] ?? ''),
            ];
            if ($renameHome && isset($src['title']) && is_string($src['title']) && $src['title'] !== '') {
                $payload['title'] = $src['title'];
                $payload['seo_title'] = $src['title'];
            }

            return $payload;
        });
        $page->status = 'published';
        $page->save();
    }

    /**
     * @param  array<string, mixed>  $src
     * @return array<string, mixed>
     */
    private function landingBlocks(array $src): array
    {
        $blocks = [
            'hero' => is_array($src['hero'] ?? null) ? $src['hero'] : [],
            'features_title' => (string) ($src['features_title'] ?? ''),
            'features' => is_array($src['features'] ?? null) ? $src['features'] : [],
            'form' => [
                'enabled' => true,
                'title' => (string) ($src['form_title'] ?? ''),
            ],
            'cta' => [
                'band' => (string) ($src['cta_band'] ?? ''),
                'button' => (string) ($src['cta_button'] ?? ''),
            ],
        ];

        foreach (['stats', 'process_title', 'process', 'cases_title', 'cases', 'faq_title', 'faq', 'gallery_title', 'gallery'] as $key) {
            if (isset($src[$key])) {
                $blocks[$key] = $src[$key];
            }
        }

        return $blocks;
    }

    private function landingHome(): ?LandingPage
    {
        $id = SiteRuntime::landingHomeId();
        if ($id) {
            $page = LandingPage::query()->find($id);
            if ($page) {
                return $page;
            }
        }

        return LandingPage::query()->where('is_home', true)->first()
            ?? LandingPage::query()->orderBy('id')->first();
    }
}
