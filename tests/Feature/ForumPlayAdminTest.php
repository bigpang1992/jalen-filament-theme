<?php

namespace Tests\Feature;

use App\Filament\Pages\ForumSettingsPage;
use App\Filament\Resources\Forum\Medals\Pages\ManageMedals;
use App\Filament\Resources\Forum\Posts\Pages\ManageForumPosts;
use App\Filament\Resources\Forum\Props\Pages\ManageProps;
use App\Filament\Resources\Forum\Threads\Pages\ManageForumThreads;
use App\Filament\Resources\Forum\UserMedals\Pages\ManageUserMedals;
use App\Models\Forum\ForumMedal;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumPropLog;
use App\Models\Forum\ForumRating;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserMedal;
use App\Models\Forum\ForumUserProp;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumSettings;
use Filament\Actions\Testing\TestAction;
use Jalen\FilamentTheme\Foundation\Models\AdminUser;
use Livewire\Livewire;
use Tests\ForumAdminTestCase;

class ForumPlayAdminTest extends ForumAdminTestCase
{
    public function test_pages_render(): void
    {
        $post = ForumPost::query()->firstOrFail();
        $prop = ForumProp::query()->firstOrFail();
        ForumRating::query()->create(['post_id' => $post->id, 'customer_id' => $this->demo('azhe')->id, 'score' => 2]);
        ForumPropLog::query()->create(['customer_id' => $post->customer_id, 'prop_id' => $prop->id, 'effect' => $prop->effect, 'action' => 'buy', 'cost' => 10]);

        foreach (['medals', 'user-medals', 'props', 'prop-logs', 'ratings', 'threads', 'posts'] as $slug) {
            $this->get($this->adminUrl('forum/'.$slug))->assertOk()->assertDontSee('forum_play.', false)->assertDontSee('admin.forum.', false);
        }

        Livewire::test(ForumSettingsPage::class)
            ->assertDontSee('forum_play.', false)
            ->set('data.rating_max', 20)
            ->set('data.props_enabled', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(20, ForumSettings::int('rating_max'));
        $this->assertFalse(ForumSettings::bool('props_enabled'));
    }

    public function test_medal_and_prop_management(): void
    {
        Livewire::test(ManageMedals::class)
            ->callAction('create', ['name' => '测试勋章', 'condition' => 'exp', 'threshold' => 0])
            ->assertHasActionErrors(['threshold']);
        Livewire::test(ManageMedals::class)
            ->callAction('create', ['name' => '测试勋章', 'condition' => 'manual'])
            ->assertHasNoActionErrors();
        $medal = ForumMedal::query()->where('name', '测试勋章')->firstOrFail();
        $member = ForumProfile::query()->where('username', 'azhe')->firstOrFail();

        Livewire::test(ManageMedals::class)
            ->callAction(TestAction::make('grantMedal')->table($medal), ['customer_id' => $member->customer_id, 'note' => '贡献'])
            ->assertHasNoActionErrors();
        $holding = ForumUserMedal::query()->where(['medal_id' => $medal->id, 'customer_id' => $member->customer_id])->firstOrFail();

        Livewire::test(ManageUserMedals::class)
            ->callAction(TestAction::make('revokeMedal')->table($holding))
            ->assertHasNoActionErrors();
        $this->assertNotNull($holding->fresh()->revoked_at);

        Livewire::test(ManageUserMedals::class)
            ->callAction('grantMedal', ['medal_id' => $medal->id, 'customer_id' => $member->customer_id])
            ->assertHasNoActionErrors();
        $this->assertNull($holding->fresh()->revoked_at);

        Livewire::test(ManageProps::class)
            ->callAction('create', ['name' => '测试道具', 'effect' => 'bump', 'price' => 5, 'stock' => null])
            ->assertHasNoActionErrors();
        $prop = ForumProp::query()->where('name', '测试道具')->firstOrFail();
        $this->assertNull($prop->stock);

        ForumUserProp::query()->create(['customer_id' => $member->customer_id, 'prop_id' => $prop->id, 'qty' => 1]);
        Livewire::test(ManageProps::class)->callAction(TestAction::make('delete')->table($prop));
        $this->assertDatabaseHas('forum_props', ['id' => $prop->id]);
    }

    public function test_bulk_and_trash_actions(): void
    {
        $threads = ForumThread::query()->where('is_sticky', false)->limit(2)->get();
        Livewire::test(ManageForumThreads::class)
            ->selectTableRecords($threads->modelKeys())
            ->callAction(TestAction::make('bulkModerate')->table()->bulk(), ['action' => 'sticky'])
            ->assertHasNoActionErrors();
        $this->assertSame(2, ForumThread::query()->whereKey($threads->modelKeys())->where('is_sticky', true)->count());

        $thread = $threads->first();
        ForumModeration::delete($thread->firstPost);
        Livewire::test(ManageForumThreads::class)
            ->filterTable('trash')
            ->assertCanSeeTableRecords([$thread])
            ->assertCanNotSeeTableRecords([$threads->last()])
            ->callAction(TestAction::make('restoreTrashed')->table($thread));
        $this->assertSame(ForumThread::PUBLISHED, $thread->fresh()->status);

        $reply = ForumPost::query()->where('is_first', false)->firstOrFail();
        ForumModeration::delete($reply);
        Livewire::test(ManageForumPosts::class)
            ->filterTable('trash')
            ->assertCanSeeTableRecords([$reply])
            ->callAction(TestAction::make('restoreTrashed')->table($reply));
        $this->assertSame(ForumThread::PUBLISHED, $reply->fresh()->status);

        Livewire::test(ManageForumPosts::class)
            ->selectTableRecords([$reply->id])
            ->callAction(TestAction::make('bulkModerate')->table()->bulk(), ['action' => 'delete'])
            ->assertHasNoActionErrors();
        $this->assertSame(ForumThread::DELETED, $reply->fresh()->status);

        Livewire::test(ManageForumPosts::class)->callAction(TestAction::make('purgeTrashed')->table($reply));
        $this->assertDatabaseMissing('forum_posts', ['id' => $reply->id]);
    }

    public function test_admin_without_permission_is_denied(): void
    {
        $user = AdminUser::query()->create(['username' => 'nobody', 'password' => 'password', 'name' => 'Nobody']);
        $this->actingAs($user, 'admin');
        $this->get($this->adminUrl('forum/medals'))->assertForbidden();
        $this->get($this->adminUrl('forum/ratings'))->assertForbidden();
    }
}
