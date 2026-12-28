<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumNoticeType;
use App\Enums\Forum\ForumRankingMetric;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumPresence;
use App\Support\Forum\Social\ForumRanking;
use App\Support\Forum\Social\ForumSocialHooks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumSocialDirectoryTest extends ForumTestCase
{
    public function test_settings_page_validates_whitelist(): void
    {
        $this->get('/forum/my/settings')->assertRedirect();
        $member = $this->member('setter');
        $other = $this->member('other');
        $this->login($member);
        $this->get('/forum/my/settings')->assertOk()->assertDontSee('forum_social.', false);

        $this->post('/forum/my/settings', ['muted' => [ForumNotifier::PURCHASED], 'pm_policy' => 'all'])->assertSessionHasErrors('muted.0');
        $this->post('/forum/my/settings', ['pm_policy' => 'everyone'])->assertSessionHasErrors('pm_policy');

        $this->post('/forum/my/settings', ['muted' => ['like', 'follow'], 'pm_policy' => 'following'])->assertRedirect('/forum/my/settings');
        $profile = ForumProfile::query()->where('customer_id', $member->id)->firstOrFail();
        $this->assertSame(['like', 'follow'], $profile->muted_notifications);
        $this->assertSame('following', $profile->pm_policy);

        ForumNotifier::send($member->id, ForumNotifier::LIKE, $other->id, null);
        $this->assertFalse(ForumNotification::query()->where('customer_id', $member->id)->exists());

        $this->post('/forum/my/settings', ['pm_policy' => 'none'])->assertSessionHasNoErrors();
        $this->assertNull($profile->fresh()->muted_notifications);
    }

    public function test_presence_is_throttled_and_excludes_banned(): void
    {
        $member = $this->member('online_a');
        $profile = ForumProfiles::for($member);
        ForumProfile::query()->whereKey($profile->id)->toBase()->update(['updated_at' => now()->subDay()]);
        $updatedAt = $profile->fresh()->updated_at;

        ForumSocialHooks::touch($profile);
        $first = $profile->fresh()->last_active_at;
        $this->assertNotNull($first);
        $this->assertTrue($updatedAt->equalTo($profile->fresh()->updated_at));

        $this->travel(60)->seconds();
        ForumSocialHooks::touch($profile->fresh());
        $this->assertTrue($first->equalTo($profile->fresh()->last_active_at));

        $this->travel(120)->seconds();
        ForumSocialHooks::touch($profile->fresh());
        $this->assertTrue($profile->fresh()->last_active_at->gt($first));

        $this->get('/forum/online')->assertOk()->assertSee('online_a')->assertDontSee('forum_social.', false);
        $this->get('/forum')->assertOk()->assertSee('jf-forum-social-sidebar', false)->assertSee('online_a')->assertDontSee('forum_social.', false);

        ForumProfile::query()->whereKey($profile->id)->update(['status' => ForumProfile::BANNED]);
        $this->get('/forum/online')->assertOk()->assertDontSee('online_a');
        ForumProfile::query()->whereKey($profile->id)->update(['status_until' => now()->subMinute()]);
        $this->assertTrue(ForumPresence::paginate()->getCollection()->contains('username', 'online_a'));

        $this->travel(1)->hours();
        $this->get('/forum/online')->assertOk()->assertSee(__('forum_social.empty_online'));
    }

    public function test_ranking_uses_whitelist_and_hides_private_data(): void
    {
        $top = $this->member('top_rank');
        ForumProfile::query()->where('customer_id', $top->id)->update(['credit' => 999999]);

        foreach (ForumRankingMetric::cases() as $metric) {
            $this->get('/forum/ranking?by='.$metric->value)->assertOk()
                ->assertDontSee('forum_social.', false)
                ->assertDontSee('top_rank@example.com', false);
        }
        $this->get('/forum/ranking?by=credit')->assertSeeInOrder(['top_rank', 'linxi']);
        $this->get('/forum/ranking?by=password')->assertOk();
        $this->get('/forum/ranking?by[]=exp')->assertOk();
        $this->get('/en/forum/ranking')->assertOk()->assertSee('Member ranking')->assertDontSee('forum_social.', false);

        ForumProfile::query()->where('customer_id', $top->id)->update(['status' => ForumProfile::BANNED]);
        $this->get('/forum/ranking?by=credit')->assertDontSee('top_rank');
        $row = ForumRanking::paginate(ForumRankingMetric::Exp)->first();
        $this->assertArrayNotHasKey('muted_notifications', $row->getAttributes());

        ForumSettings::save(['guest_can_view' => false]);
        $this->get('/forum/ranking')->assertForbidden();
        $this->get('/forum/online')->assertForbidden();
    }

    public function test_post_actions_partial_does_not_query(): void
    {
        $viewer = $this->member('viewer_a');
        $thread = ForumThread::query()->published()->where('price', 0)->firstOrFail();
        $this->login($viewer)->get('/forum/t/'.$thread->id)->assertOk()
            ->assertSee('/forum/my/messages/'.$thread->customer_id, false)
            ->assertDontSee('forum_social.', false);

        $post = $thread->firstPost()->with('author.forumProfile')->firstOrFail();
        $profile = ForumProfiles::for($viewer->fresh());
        $data = ['post' => $post, 'profile' => $profile, 'mine' => false, 'interactive' => true, 'blockedIds' => []];
        Once::flush();
        view('front.forum.social.post-actions', $data)->render();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $html = view('front.forum.social.post-actions', $data)->render();
        $this->assertSame([], DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertStringContainsString('/forum/my/messages/', $html);
    }

    public function test_translations_share_keys(): void
    {
        $base = array_keys(require lang_path('zh_CN/forum_social.php'));
        foreach (['zh_TW', 'en', 'es', 'fr', 'de', 'ja', 'ar'] as $locale) {
            $keys = array_keys(require lang_path($locale.'/forum_social.php'));
            $this->assertSame([], array_values(array_diff($base, $keys)), $locale);
            $this->assertSame([], array_values(array_diff($keys, $base)), $locale);
        }
        foreach (ForumNoticeType::optional() as $type) {
            $this->assertContains('notice_'.$type, $base);
        }
    }
}
