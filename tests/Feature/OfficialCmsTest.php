<?php

namespace Tests\Feature;

use App\Models\Cms\CmsProduct;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Tests\TestCase;

class OfficialCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_products_and_draft_visibility(): void
    {
        $this->becomeOfficial();

        $this->get('/products')
            ->assertOk()
            ->assertSee('工业用氨基乙酸', false)
            ->assertSee('images/official/products/glycine-industrial.jpg', false)
            ->assertSee('images/official/products/glycine-food.jpg', false)
            ->assertSee('images/official/products/hydantoin.jpg', false)
            ->assertDontSee('images/official/cat-glycine.jpg', false)
            ->assertSee('css/front-site.css', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('Showing', false)
            ->assertSee('第 1 条到第', false);

        $this->get('/products/glycine-industrial')
            ->assertOk()
            ->assertSee('工业用氨基乙酸', false)
            ->assertSee('images/official/products/glycine-industrial.jpg', false)
            ->assertSee('咨询此产品', false);

        CmsProduct::query()->create([
            'title' => '内部草稿产品',
            'slug' => 'draft-only',
            'excerpt' => '不应出现在前台',
            'body' => '<p>draft</p>',
            'status' => 'draft',
            'sort' => 99,
        ]);

        $this->get('/products/draft-only')->assertNotFound();
        $this->get('/products')->assertDontSee('内部草稿产品', false);
    }

    public function test_product_and_news_category_filters_and_search(): void
    {
        $this->becomeOfficial();

        $this->get('/products?category=glycine')
            ->assertOk()
            ->assertSee('工业用氨基乙酸', false)
            ->assertSee('食品添加剂用甘氨酸', false)
            ->assertDontSee('海因（乙内酰脲）', false);

        $this->get('/news?category=公示')
            ->assertOk()
            ->assertSee('建设项目环境影响评价公示', false)
            ->assertDontSee('安全生产月活动安排', false)
            ->assertSee('公示', false);

        $this->get('/en/news')
            ->assertOk()
            ->assertSee('Notice', false)
            ->assertSee('Company', false)
            ->assertDontSee('公示', false)
            ->assertDontSee('公司动态', false);

        $this->get('/en/news?category=Notice')
            ->assertOk()
            ->assertSee('Notice on environmental impact assessment', false)
            ->assertDontSee('Workplace safety month plan', false);

        $this->get('/news/safety-month')
            ->assertOk()
            ->assertSee('公司动态', false)
            ->assertSee('上一篇', false)
            ->assertSee('下一篇', false);

        $this->get('/search?q=工业用氨基乙酸')
            ->assertOk()
            ->assertSee('工业用氨基乙酸', false);

        $this->get('/search?q=安全生产月')
            ->assertOk()
            ->assertSee('安全生产月活动安排', false);

        $this->get('/search')
            ->assertOk()
            ->assertSee('请输入关键词后再搜索。', false);
    }

    public function test_starter_products_are_unavailable(): void
    {
        $this->assertSame(SiteKind::STARTER, SiteKind::current());
        $this->get('/products')->assertNotFound();
        $this->get('/products/glycine-industrial')->assertNotFound();
        $this->get('/search?q=test')->assertNotFound();
    }

    public function test_official_home_shows_product_title(): void
    {
        $this->becomeOfficial();

        $this->get('/')
            ->assertOk()
            ->assertSee('专业的甘氨酸研发生产地', false)
            ->assertSee('东华金龙', false)
            ->assertDontSee('石家庄东华金龙化工有限公司', false)
            ->assertSee('关于我们', false)
            ->assertSee('产品中心', false)
            ->assertSee('可持续发展', false)
            ->assertSee('新闻中心', false)
            ->assertSee('加入我们', false)
            ->assertSee('1979', false)
            ->assertSee('工业用氨基乙酸', false)
            ->assertSee('建设项目环境影响评价公示', false)
            ->assertSee('演示园区科创路18号', false)
            ->assertSee('400-000-1979', false)
            ->assertSee('donghua@example.com', false)
            ->assertDontSee('Jalen优选演示商城', false)
            ->assertDontSee('化工中路100号', false)
            ->assertDontSee('glycine.com.cn', false)
            ->assertDontSee('0311-66619688', false)
            ->assertDontSee('0311-66619888', false)
            ->assertDontSee('66619688', false)
            ->assertDontSee('66619888', false)
            ->assertSee('css/front-corp.css', false)
            ->assertSee('images/official/hero.jpg', false)
            ->assertSee('jf-skin-corp', false)
            ->assertSee('探索更多', false)
            ->assertSee('始于1979年', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('>案例</a>', false)
            ->assertDontSee('合作伙伴示例', false);

        $this->get('/en')
            ->assertOk()
            ->assertSee('jf-skin-corp', false)
            ->assertSee('css/front-corp.css', false)
            ->assertSee('Explore more', false)
            ->assertSee('Founded', false)
            ->assertDontSee('年创立', false)
            ->assertDontSee('工业用氨基乙酸', false)
            ->assertDontSee('关于我们', false);

        $this->get('/en/about')
            ->assertOk()
            ->assertSee('Quality system', false)
            ->assertDontSee('质量管理体系', false)
            ->assertDontSee('建厂起步', false);
    }

    public function test_applying_official_corp_writes_products(): void
    {
        $this->becomeOfficial();

        $admin = AdminUser::query()->create([
            'username' => 'cms_admin',
            'password' => 'password',
            'name' => 'CMS Admin',
        ]);

        $this->actingAs($admin, 'admin')
            ->post('/templates/official-corp/apply')
            ->assertNotFound();

        Once::flush();

        $this->assertSame(
            '工业用氨基乙酸',
            CmsProduct::query()->where('slug', 'glycine-industrial')->value('title'),
        );

        $this->get('/products/glycine-industrial')
            ->assertOk()
            ->assertSee('工业用氨基乙酸', false);

        $this->get('/templates/official-corp')->assertNotFound();
        $this->get('/docs')->assertNotFound();
    }

    public function test_about_shows_certs_timeline_and_careers_accepts_apply(): void
    {
        $this->becomeOfficial();

        $this->get('/about')
            ->assertOk()
            ->assertSee('标准与认证', false)
            ->assertSee('ISO 9001', false)
            ->assertSee('发展历程', false)
            ->assertSee('images/official/about.jpg', false)
            ->assertSee('建厂起步', false);

        $this->get('/pages/careers')
            ->assertOk()
            ->assertSee('加入我们', false)
            ->assertSee('生产操作员', false)
            ->assertSee('投递意向', false);

        $this->from('/pages/careers')
            ->post('/contact', [
                'name' => '求职者甲',
                'phone' => '13700000000',
                'email' => 'job@example.com',
                'subject' => '生产操作员',
                'message' => '希望了解岗位安排。',
                'source' => 'careers',
            ])
            ->assertRedirect('/pages/careers');

        $this->assertDatabaseHas('cms_inquiries', [
            'name' => '求职者甲',
            'source' => 'careers',
        ]);
    }

    public function test_official_header_does_not_repeat_contact_cta(): void
    {
        $this->becomeOfficial();

        $html = $this->get('/')->assertOk()->getContent();
        $header = (string) strstr($html, '</header>', true);

        $this->assertStringContainsString('href="'.route('front.cms.contact').'"', $header);
        $this->assertStringNotContainsString('class="jf-nav__cta"', $header);
    }

    public function test_official_footer_does_not_repeat_nav_links(): void
    {
        $this->becomeOfficial();

        $html = $this->get('/')->assertOk()->getContent();
        $footer = substr($html, (int) strpos($html, '<footer'));

        foreach (['/products', '/news', '/pages/sustainability', '/pages/careers', '/contact'] as $path) {
            $this->assertSame(1, substr_count($footer, 'href="'.url($path).'"'), $path);
        }
    }

    public function test_unprefixed_products_serve_default_locale(): void
    {
        $this->becomeOfficial();

        $this->withHeader('Accept-Language', 'zh-CN,zh;q=0.9')
            ->get('/products')
            ->assertOk();
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->get('/products/glycine-industrial')
            ->assertOk();
        $this->getWithLocalePrefix('/zh_CN/products')->assertRedirect('/products');
    }

    private function becomeOfficial(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
    }
}
