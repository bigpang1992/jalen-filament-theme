<?php

namespace Tests\Feature;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumFollow;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumProfile;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\Social\ForumRelations;
use Database\Seeders\ForumSocialSeeder;
use Tests\ForumTestCase;

class ForumSocialRelationsTest extends ForumTestCase
{
    private Customer $alice;

    private Customer $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alice = $this->member('alice');
        $this->bob = $this->member('bob');
    }

    public function test_follow_and_unfollow_are_idempotent(): void
    {
        $this->post('/forum/social/follow/'.$this->bob->id)->assertRedirect();
        $this->assertSame(0, $this->profileOf($this->bob)->follower_count);

        $this->login($this->alice);
        $this->post('/forum/social/follow/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->post('/forum/social/follow/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->assertSame(1, $this->profileOf($this->alice)->following_count);
        $this->assertSame(1, $this->profileOf($this->bob)->follower_count);

        $this->post('/forum/social/unfollow/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->post('/forum/social/unfollow/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->assertSame(0, $this->profileOf($this->alice)->following_count);
        $this->assertSame(0, $this->profileOf($this->bob)->follower_count);

        $this->post('/forum/social/follow/'.$this->bob->id);
        $this->assertSame(1, ForumNotification::query()->where('customer_id', $this->bob->id)->where('type', ForumNotifier::FOLLOW)->count());

        $this->post('/forum/social/follow/'.$this->alice->id)->assertSessionHasErrors('forum');
        $guest = Customer::query()->create(['name' => '游客', 'email' => 'guest-follow@example.com']);
        $this->post('/forum/social/follow/'.$guest->id)->assertSessionHasErrors('forum');
        $this->post('/forum/social/block/'.$this->alice->id)->assertSessionHasErrors('forum');
    }

    public function test_relation_tabs(): void
    {
        $board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
        ForumPosting::createThread(ForumProfiles::for($this->bob), $board, new ForumThreadInput('鲍勃的新主题', '内容'));

        $this->login($this->alice)->post('/forum/social/follow/'.$this->bob->id);
        $this->get('/forum/my/relations?tab=friends')->assertOk()->assertSee(__('forum_social.empty_relations'));
        $this->login($this->bob)->post('/forum/social/follow/'.$this->alice->id);

        $this->login($this->alice);
        foreach (['following', 'followers', 'friends', 'unknown'] as $tab) {
            $this->get('/forum/my/relations?tab='.$tab)->assertOk()->assertSee('bob')->assertDontSee('forum_social.', false);
        }
        $this->get('/forum/my/relations?tab=blocked')->assertOk()->assertDontSee('forum_social.', false);
        $this->get('/forum/my/relations?tab=feed')->assertOk()->assertSee('鲍勃的新主题')->assertDontSee('forum_social.', false);
        $this->get('/forum/u/'.$this->bob->id)->assertOk()
            ->assertSee('/forum/social/unfollow/'.$this->bob->id, false)
            ->assertSee('/forum/my/messages/'.$this->bob->id, false)
            ->assertDontSee('forum_social.', false);
    }

    public function test_block_removes_follows_and_prevents_contact(): void
    {
        $this->login($this->alice)->post('/forum/social/follow/'.$this->bob->id);
        $this->login($this->bob)->post('/forum/social/follow/'.$this->alice->id);

        $this->login($this->alice);
        $this->post('/forum/social/block/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->post('/forum/social/block/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->assertSame([$this->bob->id], ForumRelations::blockedIds($this->alice->id));
        $this->assertTrue(ForumRelations::hasBlocked($this->alice->id, $this->bob->id));
        $this->assertTrue(ForumRelations::isBlockedEitherWay($this->bob->id, $this->alice->id));
        $this->assertFalse(ForumFollow::query()->whereIn('follower_id', [$this->alice->id, $this->bob->id])->exists());
        foreach ([$this->alice, $this->bob] as $customer) {
            $this->assertSame(0, $this->profileOf($customer)->follower_count);
            $this->assertSame(0, $this->profileOf($customer)->following_count);
        }
        $this->get('/forum/my/relations?tab=blocked')->assertOk()->assertSee('bob');

        $this->login($this->bob);
        $this->post('/forum/social/follow/'.$this->alice->id)->assertSessionHasErrors('forum');
        $this->post('/forum/my/messages/'.$this->alice->id, ['body' => 'hello'])->assertSessionHasErrors('forum');
        $this->post('/forum/social/unblock/'.$this->alice->id);
        $this->assertTrue(ForumRelations::hasBlocked($this->alice->id, $this->bob->id));

        $this->login($this->alice)->post('/forum/social/unblock/'.$this->bob->id)->assertSessionHasNoErrors();
        $this->assertFalse(ForumRelations::isBlockedEitherWay($this->alice->id, $this->bob->id));
        $this->login($this->bob)->post('/forum/social/follow/'.$this->alice->id)->assertSessionHasNoErrors();
    }

    public function test_demo_data_is_idempotent(): void
    {
        $linxi = $this->demo('linxi');
        $before = $this->profileOf($linxi)->follower_count;
        $this->assertGreaterThan(0, $before);
        $this->seed(ForumSocialSeeder::class);
        $this->assertSame($before, $this->profileOf($linxi)->follower_count);
        $this->assertSame(ForumFollow::query()->where('followee_id', $linxi->id)->count(), $before);
    }

    private function profileOf(Customer $customer): ForumProfile
    {
        return ForumProfile::query()->where('customer_id', $customer->id)->firstOrFail();
    }
}
