<?php

namespace Tests\Feature;

use App\Filament\Pages\ForumSettingsPage;
use App\Filament\Resources\Forum\Boards\Pages\ManageForumBoards;
use App\Filament\Resources\Forum\Moderators\Pages\ManageForumModerators;
use App\Filament\Resources\Forum\Profiles\Pages\ManageForumProfiles;
use App\Filament\Resources\Forum\Threads\Pages\ManageForumThreads;
use App\Filament\Resources\Shop\Products\Pages\EditProduct;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Product;
use App\Support\Forum\ForumSettings;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Foundation\Models\AdminRole;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\TestCase;

class ForumAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('JALEN_SITE_KIND=forum_shop');
        $_ENV['JALEN_SITE_KIND'] = 'forum_shop';
        $_SERVER['JALEN_SITE_KIND'] = 'forum_shop';

        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        SiteRuntime::setKind(SiteKind::FORUM_SHOP);
        Once::flush();

        $user = AdminUser::query()->create(['username' => 'forum_admin', 'password' => 'password', 'name' => 'Forum Admin']);
        $user->roles()->attach(AdminRole::query()->firstOrCreate(['slug' => 'administrator'], ['name' => 'Administrator']));
        $this->actingAs($user, 'admin');
    }

    public function test_forum_admin_pages_render(): void
    {
        $base = '/'.config('jalen-foundation.admin_path', 'j7p3w8');
        $this->get($base)->assertOk()->assertSee('论坛', false)->assertDontSee('admin.forum.', false);

        foreach (['boards', 'thread-types', 'threads', 'posts', 'groups', 'moderators', 'profiles', 'reports', 'sensitive-words', 'moderation-logs', 'membership-plans', 'purchases'] as $slug) {
            $this->get($base.'/forum/'.$slug)->assertOk()->assertDontSee('admin.forum.', false)->assertDontSee('admin.nav.', false);
        }
        $this->get($base.'/forum-settings')->assertOk()->assertDontSee('admin.forum.', false);
    }

    public function test_forum_admin_actions(): void
    {
        Livewire::test(ForumSettingsPage::class)
            ->set('data.credit_redeem_enabled', false)
            ->set('data.credit_redeem_rate', 200)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertFalse(ForumSettings::bool('credit_redeem_enabled'));
        $this->assertSame(200, ForumSettings::int('credit_redeem_rate'));

        Livewire::test(ManageForumBoards::class)
            ->callAction('create', ['slug' => 'new-board', 'name' => '新版块', 'access_mode' => 'public'])
            ->assertHasNoActionErrors();
        $this->assertTrue(ForumBoard::query()->where('slug', 'new-board')->exists());

        $thread = ForumThread::query()->where('is_sticky', false)->firstOrFail();
        Livewire::test(ManageForumThreads::class)
            ->callAction(TestAction::make('moderate')->table($thread), ['action' => 'sticky'])
            ->assertHasNoActionErrors();
        $this->assertTrue($thread->fresh()->is_sticky);

        $profile = ForumProfile::query()->where('username', 'azhe')->firstOrFail();
        Livewire::test(ManageForumProfiles::class)
            ->callAction(TestAction::make('credit')->table($profile), ['delta' => 20])
            ->assertHasNoActionErrors();

        Livewire::test(ManageForumModerators::class)
            ->callAction('create', ['board_id' => ForumBoard::query()->where('slug', 'lounge')->value('id'), 'customer_id' => $profile->customer_id])
            ->assertHasNoActionErrors();

        $product = Product::query()->where('slug', 'forum-gift-code')->firstOrFail();
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertOk()
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('virtual', $product->fresh()->product_kind);
    }
}
