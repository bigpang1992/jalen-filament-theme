<?php

namespace Tests\Feature;

use App\Filament\Resources\Cms\Pages\CmsPageResource;
use App\Filament\Resources\Cms\Pages\Pages\CreateCmsPage;
use App\Filament\Resources\Cms\Pages\Pages\EditCmsPage;
use App\Filament\Support\FrontI18nForm;
use App\Models\Cms\CmsPage;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\TestCase;

class FrontI18nAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('JALEN_SITE_KIND=official');
        $_ENV['JALEN_SITE_KIND'] = 'official';
        $_SERVER['JALEN_SITE_KIND'] = 'official';

        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        SiteRuntime::setKind(SiteKind::OFFICIAL);
        Once::flush();
        $this->actingAs($this->superAdmin(), 'admin');
    }

    public function test_pack_and_unpack_keep_old_locale_fields(): void
    {
        $unpacked = FrontI18nForm::unpackFill([
            'title' => '关于我们',
            'i18n' => [
                'en' => ['title' => 'About us', 'excerpt' => 'Company profile'],
                'ar' => ['title' => 'من نحن'],
            ],
        ], FrontI18nForm::pageSpec());

        $this->assertSame('About us', $unpacked['locale_copy']['en']['title']);
        $this->assertSame('Company profile', $unpacked['locale_copy']['en']['excerpt']);
        $this->assertArrayNotHasKey('i18n', $unpacked);

        $packed = FrontI18nForm::packSave([
            'title' => '关于我们',
            'excerpt' => '公司介绍',
            'locale_copy' => [
                'en' => ['title' => 'About our mill', 'excerpt' => ''],
            ],
        ], FrontI18nForm::pageSpec(), [
            'en' => ['title' => 'About us', 'excerpt' => 'Company profile', 'body' => '<p>Keep</p>'],
            'ar' => ['title' => 'من نحن'],
        ]);

        $this->assertSame('关于我们', $packed['i18n']['zh_CN']['title']);
        $this->assertSame('About our mill', $packed['i18n']['en']['title']);
        $this->assertSame('<p>Keep</p>', $packed['i18n']['en']['body']);
        $this->assertArrayNotHasKey('excerpt', $packed['i18n']['en']);
        $this->assertSame('من نحن', $packed['i18n']['ar']['title']);
        $this->assertArrayNotHasKey('locale_copy', $packed);
    }

    public function test_invalid_i18n_json_does_not_wipe_default_fields(): void
    {
        $unpacked = FrontI18nForm::unpackFill([
            'title' => '关于我们',
            'i18n' => '{not-json',
        ], FrontI18nForm::pageSpec());

        $this->assertSame('关于我们', $unpacked['title']);
        $this->assertNull($unpacked['locale_copy']['en']['title']);
    }

    public function test_edit_page_fills_language_fields_without_json_box(): void
    {
        $page = CmsPage::query()->where('slug', 'about')->firstOrFail();

        Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
            ->assertOk()
            ->assertSee('English')
            ->assertSee('繁體中文')
            ->assertDontSee('العربية')
            ->assertDontSee('多语言 JSON')
            ->assertDontSee('Locale JSON')
            ->assertSet('data.locale_copy.en.title', 'About us');
    }

    public function test_saving_english_title_shows_on_front_english_page(): void
    {
        $page = CmsPage::query()->where('slug', 'about')->firstOrFail();

        Livewire::test(EditCmsPage::class, ['record' => $page->getKey()])
            ->fillForm([
                'locale_copy.en.title' => 'About our demo mill',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('About our demo mill', $page->i18n['en']['title'] ?? null);
        $this->assertSame('关于我们', $page->title);
        $this->assertNotEmpty($page->i18n['ja']['title'] ?? null);

        $this->get('/en/about')
            ->assertOk()
            ->assertSee('About our demo mill', false);

        $this->get('/zh_CN/about')
            ->assertOk()
            ->assertSee('关于我们', false);
    }

    public function test_create_page_form_has_language_tabs(): void
    {
        Livewire::test(CreateCmsPage::class)
            ->assertOk()
            ->assertSee('多语言内容')
            ->assertSee('English')
            ->assertDontSee('العربية')
            ->assertDontSee('多语言 JSON');

        $this->get(CmsPageResource::getUrl('create'))
            ->assertOk()
            ->assertDontSee('多语言 JSON');
    }

    private function superAdmin(): AdminUser
    {
        $user = AdminUser::query()->create([
            'username' => 'i18n_admin',
            'password' => 'password',
            'name' => 'I18n Admin',
        ]);
        $role = AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']);
        $user->roles()->attach($role);

        return $user;
    }
}
