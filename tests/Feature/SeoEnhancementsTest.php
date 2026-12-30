<?php

namespace Tests\Feature;

use App\Models\UrlRedirect;
use App\Support\FrontJsonLd;
use App\Support\FrontSeo;
use App\Support\SeoImageName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalize_url_redirects_uppercase_trailing_and_duplicate_slashes(): void
    {
        $this->get('/ABOUT/')
            ->assertStatus(301)
            ->assertRedirect('/about');

        $this->get('/NEWS//List?foo=bar')
            ->assertStatus(301)
            ->assertRedirect('/news/list?foo=bar');
    }

    public function test_apply_url_redirect_301_preserves_query_and_increments_hits(): void
    {
        $redirect = UrlRedirect::register('/old-guide/', '/new-guide');
        $this->assertNotNull($redirect);

        $this->get('/old-guide?ref=seo')
            ->assertStatus(301)
            ->assertRedirect('/new-guide?ref=seo');

        $this->assertSame(1, $redirect->fresh()->hits);
    }

    public function test_apply_url_redirect_preserves_locale_prefix(): void
    {
        UrlRedirect::register('/legacy-page', '/target-page');

        $this->get('/en/legacy-page?a=1')
            ->assertStatus(301)
            ->assertRedirect('/en/target-page?a=1');
    }

    public function test_front_seo_query_noindex_and_canonical_with_page(): void
    {
        $this->get('/?sort=latest')
            ->assertOk()
            ->assertSee('name="robots" content="noindex, nofollow"', false);

        $this->assertSame(
            'http://localhost/news',
            FrontSeo::canonicalWithPage(1, 'http://localhost/news?page=99'),
        );
        $this->assertSame(
            'http://localhost/news?page=3',
            FrontSeo::canonicalWithPage(3, 'http://localhost/news?page=99'),
        );
        $this->assertSame('@acme', FrontSeo::twitterHandle('https://x.com/acme'));
        $this->assertSame('@acme', FrontSeo::twitterHandle('@acme'));
        $this->assertSame('weekly', FrontSeo::sitemapChangefreq('product'));
    }

    public function test_front_json_ld_author_blog_posting_breadcrumb_video_and_faq(): void
    {
        $brandAuthor = FrontJsonLd::author('Acme', 'Acme', 'https://example.com/', 'https://example.com/about', 'https://example.com');
        $this->assertSame('Organization', $brandAuthor['@type']);
        $this->assertSame('https://example.com#organization', $brandAuthor['@id']);
        $this->assertSame('https://example.com/', $brandAuthor['url']);

        $emptyAuthor = FrontJsonLd::author('  ', 'Acme', 'https://example.com/', 'https://example.com/about', 'https://example.com');
        $this->assertSame('Organization', $emptyAuthor['@type']);

        $personAuthor = FrontJsonLd::author('Alice', 'Acme', 'https://example.com/', 'https://example.com/about', 'https://example.com');
        $this->assertSame([
            '@type' => 'Person',
            'name' => 'Alice',
            'url' => 'https://example.com/about',
        ], $personAuthor);

        $post = FrontJsonLd::blogPosting(
            'Hello',
            'Summary',
            'https://example.com/blog/hello',
            ['/img/a.webp', '/img/b.webp'],
            '2026-12-01T00:00:00+00:00',
            '2026-12-02T00:00:00+00:00',
            $personAuthor,
            'en_US',
        );
        $this->assertSame('BlogPosting', $post['@type']);
        $this->assertSame('en-US', $post['inLanguage']);
        $this->assertCount(2, $post['image']);

        $crumbs = FrontJsonLd::breadcrumbList([
            ['name' => 'Home', 'url' => 'https://example.com/'],
            ['name' => 'Blog', 'url' => 'https://example.com/blog'],
        ]);
        $this->assertSame('BreadcrumbList', $crumbs['@type']);
        $this->assertSame(2, $crumbs['itemListElement'][1]['position']);

        $video = FrontJsonLd::videoObject(
            'Demo',
            'Desc',
            '/img/thumb.webp',
            '2026-12-01T12:00:00+08:00',
            '/video/demo.mp4',
        );
        $this->assertSame('VideoObject', $video['@type']);
        $this->assertSame('2026-12-01T12:00:00+08:00', $video['uploadDate']);

        $faq = FrontJsonLd::faqPage('FAQ', 'Desc', 'https://example.com/faq', [
            ['q' => 'What?', 'a' => 'This.', 'url' => 'https://example.com/faq#what'],
        ]);
        $this->assertSame('https://example.com/faq#what', $faq['mainEntity'][0]['url']);
    }

    public function test_seo_image_name_helpers(): void
    {
        $this->assertSame(
            'classic-leather-bag-more-front.webp',
            SeoImageName::make('The Classic Leather Bag & More', 'front'),
        );
        $this->assertSame(
            'classic-leather-bag-front.webp',
            SeoImageName::make('The Classic Leather Bag', 'front'),
        );
        $this->assertSame(
            'custom-name.png',
            SeoImageName::resolve('Ignored', 'front', 'Custom Name!', 'png'),
        );
        $this->assertTrue(SeoImageName::isSeoFileName('/uploads/classic-bag-front.webp'));
        $this->assertFalse(SeoImageName::isSeoFileName('/uploads/IMG_8492.JPG'));
        $this->assertSame(
            'item-front-2.webp',
            SeoImageName::deduplicate('item-front.webp', ['item-front.webp']),
        );
        $this->assertSame(
            'Classic Bag front view',
            SeoImageName::defaultAlt('Classic Bag', 'front', ['front' => 'front view']),
        );
    }

    public function test_robots_disallows_api_and_sitemap_has_changefreq(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /api/', false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<changefreq>', false);
    }
}
