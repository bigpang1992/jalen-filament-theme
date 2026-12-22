<?php

namespace Tests\Feature;

use App\Filament\Resources\Cms\Articles\ArticleResource;
use App\Filament\Resources\Cms\Articles\Pages\ListArticles;
use App\Filament\Resources\Cms\Cases\CaseResource;
use App\Filament\Resources\Cms\Cases\Pages\EditCase;
use App\Filament\Resources\Cms\Cases\Pages\ListCases;
use App\Filament\Resources\Cms\Inquiries\InquiryResource;
use App\Filament\Resources\Cms\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Cms\Pages\Pages\ListCmsPages;
use App\Filament\Resources\Cms\Products\CmsProductResource;
use App\Filament\Resources\Cms\Products\Pages\ListCmsProducts;
use App\Filament\Resources\Landing\Pages\LandingPageResource;
use App\Filament\Resources\Landing\Pages\Pages\ListLandingPages;
use App\Filament\Resources\Shop\Brands\BrandResource;
use App\Models\Cms\CmsArticle;
use App\Models\Cms\CmsCase;
use App\Models\Cms\CmsInquiry;
use App\Models\Cms\CmsPage;
use App\Models\Cms\CmsProduct;
use App\Models\Landing\LandingPage;
use App\Models\Shop\Brand;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminResourceEditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('JALEN_SITE_KIND=landing');
        $_ENV['JALEN_SITE_KIND'] = 'landing';
        $_SERVER['JALEN_SITE_KIND'] = 'landing';

        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        SiteRuntime::setKind(SiteKind::LANDING);
        Once::flush();
        $this->actingAs($this->superAdmin(), 'admin');
    }

    public function test_super_admin_can_open_and_save_case_edit(): void
    {
        $case = CmsCase::query()->where('slug', 'cafe-brand')->firstOrFail();

        $this->assertTrue(CaseResource::canCreate());
        $this->assertTrue(CaseResource::canEdit($case));
        $this->assertTrue(CaseResource::canDelete($case));
        $this->assertTrue(CaseResource::getEditAuthorizationResponse($case)->allowed());

        Livewire::test(ListCases::class)
            ->assertOk()
            ->assertActionVisible(TestAction::make('edit')->table($case))
            ->assertActionVisible(TestAction::make('delete')->table($case));

        $this->get(CaseResource::getUrl('edit', ['record' => $case]))->assertOk();

        Livewire::test(EditCase::class, ['record' => $case->getKey()])
            ->assertOk()
            ->fillForm(['title' => '已改案例标题'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('已改案例标题', $case->refresh()->title);
    }

    public function test_super_admin_sibling_lists_expose_edit(): void
    {
        $article = CmsArticle::query()->orderByDesc('published_at')->firstOrFail();
        $page = CmsPage::query()->orderBy('sort')->firstOrFail();
        $product = CmsProduct::query()->orderBy('sort')->firstOrFail();
        $landing = LandingPage::query()->orderBy('id')->firstOrFail();
        $brand = Brand::factory()->create();
        $inquiry = CmsInquiry::query()->create([
            'name' => '测试访客',
            'message' => '想了解产品',
            'status' => 'new',
        ]);

        $this->assertTrue(ArticleResource::canEdit($article));
        $this->assertTrue(CmsPageResource::canEdit($page));
        $this->assertTrue(CmsProductResource::canEdit($product));
        $this->assertTrue(LandingPageResource::canEdit($landing));
        $this->assertTrue(BrandResource::canEdit($brand));
        $this->assertTrue(InquiryResource::canEdit($inquiry));
        $this->assertFalse(InquiryResource::canCreate());

        Livewire::test(ListArticles::class)
            ->assertActionVisible(TestAction::make('edit')->table($article));
        Livewire::test(ListCmsPages::class)
            ->assertActionVisible(TestAction::make('edit')->table($page));
        Livewire::test(ListCmsProducts::class)
            ->assertActionVisible(TestAction::make('edit')->table($product));
        Livewire::test(ListLandingPages::class)
            ->assertActionVisible(TestAction::make('edit')->table($landing));
        Livewire::test(ListInquiries::class)
            ->assertActionVisible(TestAction::make('mark_done')->table($inquiry));

        $this->get(ArticleResource::getUrl('edit', ['record' => $article]))->assertOk();
        $this->get(CmsPageResource::getUrl('edit', ['record' => $page]))->assertOk();
        $this->get(LandingPageResource::getUrl('edit', ['record' => $landing]))->assertOk();
    }

    public function test_view_only_role_still_cannot_edit_cases(): void
    {
        $case = CmsCase::query()->firstOrFail();
        $inquiry = CmsInquiry::query()->create([
            'name' => '只读访客',
            'message' => '不能改',
            'status' => 'new',
        ]);
        $this->actingAs($this->adminWith(['cms.view']), 'admin');

        $this->assertFalse(CaseResource::canCreate());
        $this->assertFalse(CaseResource::canEdit($case));
        $this->assertFalse(CaseResource::canDelete($case));
        $this->assertTrue(CaseResource::canViewAny());
        $this->assertFalse(InquiryResource::canEdit($inquiry));

        $this->get(CaseResource::getUrl('index'))->assertOk();
        $this->get(CaseResource::getUrl('edit', ['record' => $case]))->assertForbidden();

        Livewire::test(ListCases::class)
            ->assertActionHidden(TestAction::make('edit')->table($case));
    }

    private function superAdmin(): AdminUser
    {
        $user = AdminUser::query()->whereHas('roles', fn ($query) => $query->where('slug', 'administrator'))->first();
        if ($user instanceof AdminUser) {
            return $user;
        }

        $user = AdminUser::query()->create([
            'username' => 'super_edit',
            'password' => 'password',
            'name' => 'Super Edit',
        ]);
        $role = AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * @param  list<string>  $slugs
     */
    private function adminWith(array $slugs): AdminUser
    {
        $suffix = Str::lower(Str::random(6));
        $user = AdminUser::query()->create([
            'username' => 'viewer_'.$suffix,
            'password' => 'password',
            'name' => 'Viewer',
        ]);
        $role = AdminRole::query()->create([
            'name' => 'Viewer '.$suffix,
            'slug' => 'viewer-'.$suffix,
        ]);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user->roles()->attach($role);

        return $user;
    }
}
