<?php

namespace Database\Seeders;

use App\Models\Landing\LandingPage;
use App\Support\LandingDemo;
use App\Support\SiteRuntime;
use Illuminate\Database\Seeder;

class LandingSiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->remapLegacySkins();

        foreach (['trial', 'event', 'visit'] as $slug) {
            $this->upsertDemo($slug);
        }

        $home = LandingPage::query()->where('is_home', true)->first()
            ?? LandingPage::query()->orderBy('id')->first();
        if ($home) {
            SiteRuntime::setLandingHome((int) $home->id);
        }
    }

    private function upsertDemo(string $slug): void
    {
        $demo = LandingDemo::page($slug);
        $page = LandingPage::query()->where('slug', $slug)->first();
        $payload = [
            'title' => $demo['title'],
            'skin' => $page?->skin ?: $demo['skin'],
            'status' => 'published',
            'is_home' => $slug === 'trial',
            'published_at' => $page?->published_at ?? now(),
            'seo_title' => $demo['seo_title'],
            'seo_description' => $demo['seo_description'],
            'blocks' => $demo['blocks'],
            'i18n' => LandingDemo::i18n($slug),
        ];

        if ($page) {
            unset($payload['is_home']);
            $page->update($payload);

            return;
        }

        LandingPage::query()->create($payload + ['slug' => $slug]);
    }

    private function remapLegacySkins(): void
    {
        $map = [
            'tech-aurora' => 'landing-trial',
            'event-stage' => 'landing-event',
            'restaurant-warm' => 'landing-booking',
        ];

        foreach (LandingPage::query()->get() as $page) {
            $skin = (string) $page->skin;
            if (isset($map[$skin])) {
                $page->update(['skin' => $map[$skin]]);
            }
        }
    }
}
