<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumMessageReportStatus;
use App\Models\Forum\ForumConversation;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumMessage;
use App\Models\Forum\ForumMessageReport;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumSensitiveWord;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Social\ForumInbox;
use App\Support\Forum\Social\ForumSocialHooks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumSocialMessagesTest extends ForumTestCase
{
    private Customer $alice;

    private Customer $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alice = $this->member('alice');
        $this->bob = $this->member('bob');
    }

    public function test_send_read_and_manage_conversation(): void
    {
        $this->get('/forum/my/messages')->assertRedirect();

        $this->login($this->alice);
        $this->get('/forum/my/messages/'.$this->bob->id)->assertOk()->assertDontSee('forum_social.', false);
        $this->assertFalse(ForumConversation::query()->between($this->alice->id, $this->bob->id)->exists());

        $this->send($this->bob, '你好 <script>alert(1)</script>')->assertRedirect('/forum/my/messages/'.$this->bob->id);
        $this->send($this->bob, '第二条')->assertSessionHasNoErrors();
        $this->assertSame(2, ForumSocialHooks::unreadMessages($this->bob->id));
        $this->assertSame(0, ForumSocialHooks::unreadMessages($this->alice->id));

        DB::flushQueryLog();
        DB::enableQueryLog();
        ForumSocialHooks::unreadMessages($this->bob->id);
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();

        $this->login($this->bob);
        $this->get('/forum/my/messages')->assertOk()->assertSee('alice')->assertDontSee('forum_social.', false);
        $this->get('/forum/my/messages/'.$this->alice->id)->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('forum_social.', false);
        $this->assertSame(0, ForumSocialHooks::unreadMessages($this->bob->id));
        $this->assertSame(0, ForumMessage::query()->where('sender_id', $this->alice->id)->whereNull('read_at')->count());

        $this->send($this->alice, '收到')->assertSessionHasNoErrors();
        $this->assertSame(1, ForumConversation::query()->between($this->alice->id, $this->bob->id)->count());

        $this->post('/forum/my/messages/'.$this->alice->id.'/clear')->assertSessionHasNoErrors();
        $this->get('/forum/my/messages/'.$this->alice->id)->assertOk()->assertDontSee('第二条');
        $this->post('/forum/my/messages/'.$this->alice->id.'/hide')->assertRedirect('/forum/my/messages');
        $this->assertSame(0, ForumInbox::conversations($this->bob->id)->total());

        $this->login($this->alice);
        $this->get('/forum/my/messages/'.$this->bob->id)->assertSee('第二条');
        $this->send($this->bob, '新消息')->assertSessionHasNoErrors();
        $this->assertSame(1, ForumInbox::conversations($this->bob->id)->total());
    }

    public function test_invalid_targets_and_duplicates(): void
    {
        $guest = Customer::query()->create(['name' => '游客', 'email' => 'guest-pm@example.com']);
        $this->login($this->alice);

        $this->send($this->alice, 'hi')->assertSessionHasErrors('forum');
        $this->send($guest, 'hi')->assertSessionHasErrors('forum');
        $this->get('/forum/my/messages/'.$guest->id)->assertNotFound();
        $this->get('/forum/my/messages/'.$this->alice->id)->assertNotFound();
        $this->post('/forum/my/messages/'.$this->bob->id.'/hide')->assertSessionHasErrors('forum');
        $this->send($this->bob, '   ')->assertSessionHasErrors('body');
        $this->send($this->bob, str_repeat('a', 1001))->assertSessionHasErrors('body');

        $this->send($this->bob, '重复内容')->assertSessionHasNoErrors();
        $this->send($this->bob, '重复内容')->assertSessionHasErrors('forum');
        $this->assertSame(1, ForumMessage::query()->where('sender_id', $this->alice->id)->count());
    }

    public function test_filter_applies_to_messages(): void
    {
        ForumSensitiveWord::query()->create(['word' => 'pmreview', 'action' => ForumSensitiveWord::REVIEW, 'is_active' => true]);
        ForumSensitiveWord::query()->create(['word' => 'pmbad', 'action' => ForumSensitiveWord::REPLACE, 'is_active' => true]);
        Once::flush();
        $this->login($this->alice);

        $this->send($this->bob, 'pmreview')->assertSessionHasErrors('forum');
        $this->send($this->bob, 'say pmbad')->assertSessionHasNoErrors();
        $this->assertSame('say *****', ForumMessage::query()->where('sender_id', $this->alice->id)->value('body'));
    }

    public function test_anti_harassment_rules(): void
    {
        $this->login($this->alice);

        ForumSettings::save(['pm_enabled' => false]);
        $this->get('/forum/my/messages')->assertNotFound();
        $this->send($this->bob, 'one')->assertNotFound();

        ForumSettings::save(['pm_enabled' => true, 'pm_min_exp' => 50]);
        $this->send($this->bob, 'two')->assertSessionHasErrors('forum');
        ForumSettings::save(['pm_min_exp' => 0]);

        ForumGroup::query()->update(['can_message' => false]);
        $this->login($this->alice);
        $this->send($this->bob, 'three')->assertSessionHasErrors('forum');
        ForumGroup::query()->update(['can_message' => true]);

        foreach ([ForumProfile::MUTED, ForumProfile::BANNED] as $status) {
            $this->setProfile($this->alice, ['status' => $status]);
            $this->login($this->alice);
            $this->send($this->bob, 'four')->assertSessionHasErrors('forum');
        }
        $this->setProfile($this->alice, ['status' => ForumProfile::ACTIVE]);
        $this->login($this->alice);

        $this->setProfile($this->bob, ['pm_policy' => ForumProfile::PM_NONE]);
        $this->send($this->bob, 'five')->assertSessionHasErrors('forum');
        $this->setProfile($this->bob, ['pm_policy' => ForumProfile::PM_FOLLOWING]);
        $this->send($this->bob, 'six')->assertSessionHasErrors('forum');

        $this->login($this->bob)->post('/forum/social/follow/'.$this->alice->id)->assertSessionHasNoErrors();
        $this->login($this->alice);
        $this->send($this->bob, 'seven')->assertSessionHasNoErrors();

        $this->login($this->bob)->post('/forum/social/block/'.$this->alice->id)->assertSessionHasNoErrors();
        $this->setProfile($this->bob, ['pm_policy' => ForumProfile::PM_ALL]);
        $this->send($this->alice, 'eight')->assertSessionHasErrors('forum');
        $this->login($this->alice);
        $this->send($this->bob, 'nine')->assertSessionHasErrors('forum');
    }

    public function test_daily_and_stranger_limits(): void
    {
        ForumSettings::save(['pm_stranger_limit' => 2, 'pm_daily_limit' => 4]);
        $this->login($this->alice);
        $this->send($this->bob, 'a1')->assertSessionHasNoErrors();
        $this->send($this->bob, 'a2')->assertSessionHasNoErrors();
        $this->send($this->bob, 'a3')->assertSessionHasErrors('forum');

        $this->login($this->bob);
        $this->send($this->alice, 'b1')->assertSessionHasNoErrors();

        $this->login($this->alice);
        $this->send($this->bob, 'a4')->assertSessionHasNoErrors();
        $this->send($this->bob, 'a5')->assertSessionHasNoErrors();
        $this->send($this->bob, 'a6')->assertSessionHasErrors('forum');
        $this->assertSame(4, ForumMessage::query()->where('sender_id', $this->alice->id)->count());
    }

    public function test_only_recipient_can_report(): void
    {
        $this->login($this->alice);
        $this->send($this->bob, '举报我')->assertSessionHasNoErrors();
        $message = ForumMessage::query()->where('sender_id', $this->alice->id)->firstOrFail();
        $url = '/forum/my/messages/report/'.$message->id;

        $this->post($url, ['reason' => '自己举报'])->assertSessionHasErrors('forum');
        $this->login($this->member('carol'))->post($url, ['reason' => '越权举报'])->assertSessionHasErrors('forum');
        $this->assertSame(0, ForumMessageReport::query()->count());

        $this->login($this->bob);
        $this->post($url, ['reason' => '骚扰内容'])->assertSessionHasNoErrors();
        $this->post($url, ['reason' => '再次举报'])->assertSessionHasErrors('forum');
        $report = ForumMessageReport::query()->sole();
        $this->assertSame(ForumMessageReportStatus::Pending, $report->status);
        $this->get('/forum/my/messages/'.$this->alice->id)->assertOk()->assertSee(__('forum_social.reported'));
    }

    public function test_disabled_messages_hide_entries_and_keep_other_settings(): void
    {
        ForumSettings::save(['pm_enabled' => false]);
        Once::flush();

        $thread = ForumThread::query()->published()->where('price', 0)->firstOrFail();
        $this->login($this->alice);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee('/forum/my/messages/', false);
        $this->get('/forum/my/relations')->assertOk()->assertDontSee('/forum/my/messages/', false);
        $this->get('/forum/u/'.$this->bob->id)->assertOk()->assertDontSee('/forum/my/messages/', false);
        $this->get('/forum/my/settings')->assertOk()->assertDontSee('name="pm_policy"', false);
        $this->post('/forum/my/settings', ['muted' => ['like']])->assertRedirect('/forum/my/settings');
        $this->assertSame(ForumProfile::PM_ALL, ForumProfile::query()->where('customer_id', $this->alice->id)->value('pm_policy'));
        $this->get('/')->assertOk()->assertDontSee('/forum/my/messages', false);
    }

    private function send(Customer $to, string $body)
    {
        return $this->post('/forum/my/messages/'.$to->id, ['body' => $body]);
    }

    private function setProfile(Customer $customer, array $values): void
    {
        ForumProfile::query()->where('customer_id', $customer->id)->update($values);
    }
}
