<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteKindSettings;
use App\Filament\Resources\Cms\Inquiries\InquiryResource;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsInquiry;
use App\Models\Cms\CmsPage;
use App\Support\AppModules;
use App\Support\FrontSkin;
use App\Support\ShopPasswordReset;
use App\Support\ShopWallet;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Pages\SiteSettings;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Tests\TestCase;

class InventoryHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_finished_kind_rejects_template_apply_and_skin_change_keeps_copy(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $page->update(['title' => '运营改过的首页']);

        $admin = $this->adminWith(['settings.manage']);
        $this->actingAs($admin, 'admin')
            ->post('/zh_CN/templates/official-corp/apply')
            ->assertNotFound();

        FrontSkin::apply('official-corp');
        Once::flush();

        $this->assertSame('运营改过的首页', CmsPage::query()->where('slug', 'home')->value('title'));
        $this->assertSame('official-corp', FrontSkin::currentSlug());
    }

    public function test_inbox_role_can_open_inquiries_content_role_cannot_manage_settings(): void
    {
        AdminPermissions::sync();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        SiteRuntime::setKind(SiteKind::OFFICIAL, false);
        Once::flush();
        AppModules::applyRuntimeConfig();

        CmsInquiry::query()->create([
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'message' => 'hello inbox',
            'source' => 'contact',
            'status' => 'new',
        ]);

        $inquiry = CmsInquiry::query()->firstOrFail();
        $inbox = $this->adminWith(['cms_inquiries.view']);
        $this->actingAs($inbox, 'admin');
        $this->assertTrue(InquiryResource::canViewAny());
        $this->assertFalse(InquiryResource::canEdit($inquiry));
        $this->assertFalse(SiteSettings::canAccess());

        auth('admin')->logout();
        $this->flushSession();

        $handler = $this->adminWith(['cms_inquiries.view', 'cms_inquiries.update']);
        $this->actingAs($handler, 'admin');
        $this->assertTrue(InquiryResource::canViewAny());
        $this->assertTrue(InquiryResource::canEdit($inquiry));

        auth('admin')->logout();
        $this->flushSession();

        $editor = $this->adminWith(['cms.view', 'cms.update']);
        $this->actingAs($editor, 'admin');
        $this->assertFalse(InquiryResource::canViewAny());
        $this->assertFalse(InquiryResource::canEdit($inquiry));
        $this->assertFalse(SiteSettings::canAccess());
        $this->assertFalse(SiteKindSettings::canAccess());
        $this->get(SiteSettings::getUrl())->assertForbidden();
    }

    public function test_production_closes_demo_reset_and_wallet_recharge(): void
    {
        SiteRuntime::setKind(SiteKind::SHOP);
        Once::flush();
        $this->app['env'] = 'production';
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->assertFalse(ShopPasswordReset::usesDemoForm());
        $this->assertFalse(ShopWallet::allowsSelfRecharge());
    }

    public function test_sitemap_skips_locale_without_translation(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();

        $article = CmsArticle::query()->where('slug', 'eia-notice')->firstOrFail();
        $i18n = is_array($article->i18n) ? $article->i18n : [];
        unset($i18n['ja']);
        $article->i18n = $i18n;
        $article->save();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/zh_CN/news/eia-notice', false)
            ->assertDontSee('/ja/news/eia-notice', false);
    }

    /**
     * @param  list<string>  $slugs
     */
    private function adminWith(array $slugs): AdminUser
    {
        AdminPermissions::sync();
        $suffix = Str::lower(Str::random(6));
        $user = AdminUser::query()->create([
            'username' => 'inv_'.$suffix,
            'password' => 'Tester#Pass2026',
            'name' => 'Inv',
        ]);
        $role = AdminRole::query()->create(['name' => 'Role '.$suffix, 'slug' => 'inv-'.$suffix]);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user->roles()->attach($role);

        return $user;
    }
}
