<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteKindSettings;
use App\Filament\Support\FrontI18nForm;
use App\Support\FrontNotify;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Jalen\FilamentTheme\Foundation\Commands\DoctorCommand;
use Jalen\FilamentTheme\Foundation\Models\AdminPermission;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Jalen\FilamentTheme\Foundation\Models\SiteSetting;
use Jalen\FilamentTheme\Foundation\Resources\AdminPermissions\AdminPermissionResource;
use Jalen\FilamentTheme\Foundation\Support\AdminPermissions;
use Jalen\FilamentTheme\VisualEdit\VisualEdit;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_permissions_follow_kind_and_mirror_existing_roles(): void
    {
        SiteRuntime::setKind(SiteKind::OFFICIAL, false);
        Once::flush();

        $this->assertTrue(AdminPermission::query()->where('slug', 'cms_inquiries.view')->exists());
        $this->assertTrue(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'cms_inquiries.view')->exists()
        );
        $this->assertFalse(
            AdminPermissionResource::getEloquentQuery()->where('slug', 'landing_leads.view')->exists()
        );

        $role = AdminRole::query()->create(['name' => '内容', 'slug' => 'desk-editor']);
        $cmsView = AdminPermission::query()->where('slug', 'cms.view')->firstOrFail();
        $role->permissions()->attach($cmsView->id);
        SiteRuntime::syncPermissions();

        $inbox = AdminPermission::query()->where('slug', 'cms_inquiries.view')->firstOrFail();
        $this->assertTrue($role->permissions()->whereKey($inbox->id)->exists());
        $this->assertFalse(
            $role->permissions()->where('slug', 'landing_leads.view')->exists()
        );
    }

    public function test_front_i18n_tabs_skip_default_and_keep_disabled_locales(): void
    {
        SiteRuntime::setFrontLocales(true, 'zh_CN', ['zh_CN', 'en']);
        Once::flush();

        $this->assertSame(['en'], FrontI18nForm::tabLocales());

        $packed = FrontI18nForm::packSave([
            'title' => '主标题',
            'locale_copy' => [
                'en' => ['title' => 'EN'],
            ],
        ], FrontI18nForm::channelSpec(), [
            'zh_CN' => ['title' => '旧'],
            'en' => ['title' => 'old'],
            'ja' => ['title' => '日本語'],
        ]);

        $this->assertSame('主标题', $packed['i18n']['zh_CN']['title']);
        $this->assertSame('EN', $packed['i18n']['en']['title']);
        $this->assertSame('日本語', $packed['i18n']['ja']['title']);
    }

    public function test_notify_recipient_uses_switch_site_email_and_page_override(): void
    {
        $site = SiteSetting::query()->create([
            'site_name' => 'Desk',
            'email' => 'site@example.com',
            'notify_email' => 'leads@example.com',
            'notify_enabled' => true,
        ]);
        Once::flush();

        $this->assertSame('leads@example.com', FrontNotify::recipient());
        $this->assertSame('page@example.com', FrontNotify::recipient('page@example.com'));

        $site->update(['notify_enabled' => false]);
        Once::flush();
        $this->assertNull(FrontNotify::recipient('page@example.com'));

        $site->update(['notify_enabled' => true, 'notify_email' => null]);
        Once::flush();
        $this->assertSame('site@example.com', FrontNotify::recipient());
    }

    public function test_new_inquiry_notifies_admins_with_inbox_permission(): void
    {
        Mail::fake();
        SiteRuntime::setKind(SiteKind::OFFICIAL, false);
        SiteSetting::query()->create([
            'site_name' => 'Desk',
            'email' => 'site@example.com',
            'notify_enabled' => true,
        ]);
        Once::flush();

        $user = $this->adminWith(['cms_inquiries.view']);
        FrontNotify::inquiry('Ada', 'ada@example.com', null, 'Hi', 'hello desk', 'contact');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'notifiable_type' => $user->getMorphClass(),
        ]);
        Mail::assertQueued(\App\Mail\FrontLeadNotice::class);

        $editor = $this->adminWith(['cms.view']);
        FrontNotify::inquiry('Bob', 'bob@example.com', null, 'Hi', 'no inbox', 'contact');
        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $editor->id,
            'notifiable_type' => $editor->getMorphClass(),
        ]);
    }

    public function test_visual_edit_requires_site_switch_and_permission(): void
    {
        AdminPermissions::sync();
        $admin = $this->adminWith(['settings.manage']);
        $this->actingAs($admin, 'admin');

        $site = SiteSetting::query()->create([
            'site_name' => 'Desk',
            'visual_edit_enabled' => false,
        ]);
        Once::flush();

        $this->get('/?ve=1');
        $this->assertFalse(VisualEdit::enabled('settings.manage'));

        $site->update(['visual_edit_enabled' => true]);
        Once::flush();
        $this->get('/?ve=1');
        $this->assertTrue(VisualEdit::enabled('settings.manage'));

        $this->get('/');
        $this->assertFalse(VisualEdit::enabled('settings.manage'));
    }

    public function test_same_kind_save_does_not_seed_and_kind_change_asks_first(): void
    {
        AdminPermissions::sync();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->adminWith(['settings.manage']), 'admin');

        SiteRuntime::setKind(SiteKind::OFFICIAL, false);
        $site = SiteSetting::query()->first() ?? SiteSetting::query()->create(['site_name' => 'Keep']);
        $site->site_name = 'Keep Me';
        $site->save();
        Once::flush();

        Livewire::test(SiteKindSettings::class)
            ->fillForm([
                'site_kind' => SiteKind::OFFICIAL,
                'front_skin' => '',
            ])
            ->call('save');

        $this->assertSame('Keep Me', SiteSetting::query()->first()?->site_name);

        Livewire::test(SiteKindSettings::class)
            ->fillForm([
                'site_kind' => SiteKind::SHOP,
                'front_skin' => '',
            ])
            ->call('save')
            ->assertActionMounted('confirmKind');

        $this->assertSame(SiteKind::OFFICIAL, SiteKind::current());
    }

    public function test_doctor_snapshot_is_read_only_rows(): void
    {
        $rows = (new DoctorCommand)->snapshot(false);
        $labels = array_column($rows, 'label');

        $this->assertContains('APP_KEY', $labels);
        $this->assertContains('ADMIN_PATH', $labels);
        $this->assertContains('QUEUE', $labels);
        $this->assertContains('APP_ENV', $labels);
        $this->assertContains('MAIL_FROM_ADDRESS', $labels);
        $this->assertNotEmpty($rows[0]['status'] ?? null);
    }

    /**
     * @param  list<string>  $slugs
     */
    private function adminWith(array $slugs): AdminUser
    {
        AdminPermissions::sync();
        $suffix = Str::lower(Str::random(6));
        $user = AdminUser::query()->create([
            'username' => 'desk_'.$suffix,
            'password' => 'Tester#Pass2026',
            'name' => 'Desk',
        ]);
        $role = AdminRole::query()->create(['name' => 'Role '.$suffix, 'slug' => 'role-'.$suffix]);
        $role->permissions()->sync(AdminPermission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user->roles()->attach($role);

        return $user;
    }
}
