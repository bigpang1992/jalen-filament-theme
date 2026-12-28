<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumPropAction;
use App\Enums\Forum\ForumPropEffect;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumProp;
use App\Models\Forum\ForumPropLog;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumUserProp;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumEngagement;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\Play\Props\PropToken;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Tests\ForumTestCase;

class ForumPlayPropTest extends ForumTestCase
{
    public function test_purchase_is_idempotent_and_limited(): void
    {
        $this->get('/forum/props')->assertOk()->assertSee('置顶卡', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/my/props')->assertRedirect();

        $buyer = $this->rich('propbuyer', 300, 100);
        $sticky = $this->prop(ForumPropEffect::Sticky);
        $this->login($buyer);
        $this->get('/forum/props')->assertOk()->assertDontSee('forum_play.', false);

        $token = PropToken::issue($buyer->id, ForumPropAction::Buy, $sticky->id);
        $this->post('/forum/props/'.$sticky->id.'/buy', ['qty' => 1, 'token' => $token])->assertSessionHasNoErrors();
        $this->post('/forum/props/'.$sticky->id.'/buy', ['qty' => 1, 'token' => $token])->assertSessionHasErrors('forum');

        $this->assertSame(200, ForumRewards::balance($buyer->id));
        $this->assertSame(1, $this->qty($buyer, $sticky));
        $this->assertSame(99, $sticky->fresh()->stock);
        $this->assertSame(1, ForumPropLog::query()->where('customer_id', $buyer->id)->count());

        $this->buy($buyer, $sticky)->assertSessionHasErrors('forum');
        $this->post('/forum/props/'.$sticky->id.'/buy', ['qty' => 1, 'token' => 'forged.token'])->assertSessionHasErrors('forum');
        $other = PropToken::issue($this->member('other')->id, ForumPropAction::Buy, $sticky->id);
        $this->post('/forum/props/'.$sticky->id.'/buy', ['qty' => 1, 'token' => $other])->assertSessionHasErrors('forum');
        $this->post('/forum/props/'.$sticky->id.'/buy', ['qty' => 99, 'token' => $token])->assertSessionHasErrors('qty');
    }

    public function test_purchase_failures_roll_back(): void
    {
        $bump = $this->prop(ForumPropEffect::Bump);
        $poor = $this->rich('poor', 5);
        $bump->update(['stock' => 3]);
        $this->login($poor);
        $this->buy($poor, $bump)->assertSessionHasErrors('forum_credits');
        $this->assertSame(3, $bump->fresh()->stock);
        $this->assertSame(0, ForumPropLog::query()->count());

        $rich = $this->rich('rich', 1000);
        $this->login($rich);
        $this->buy($rich, $bump, 4)->assertSessionHasErrors('forum');
        $this->buy($rich, $this->prop(ForumPropEffect::Rename))->assertSessionHasErrors('forum');
        $bump->update(['is_active' => false]);
        $this->buy($rich, $bump)->assertSessionHasErrors('forum');
        $this->assertSame(1000, ForumRewards::balance($rich->id));

        ForumSettings::save(['props_enabled' => false]);
        $this->get('/forum/props')->assertNotFound();
        $this->get('/forum/my/props')->assertNotFound();
        $this->buy($rich, $this->prop(ForumPropEffect::Highlight))->assertSessionHasErrors('forum');
    }

    public function test_thread_effects_only_apply_to_own_threads(): void
    {
        $owner = $this->rich('owner', 1000, 100);
        $stranger = $this->member('stranger');
        $thread = $this->thread($owner, '道具主题');
        $foreign = $this->thread($stranger, '别人的主题');
        ForumThread::query()->whereKey($thread->id)->update(['last_posted_at' => now()->subDays(2)]);

        $sticky = $this->give($owner, ForumPropEffect::Sticky, 2);
        $highlight = $this->give($owner, ForumPropEffect::Highlight);
        $bump = $this->give($owner, ForumPropEffect::Bump);

        $this->login($owner);
        $this->get('/forum/my/props')->assertOk()->assertSee('道具主题', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('使用道具', false)->assertDontSee('forum_play.', false);
        $this->get('/forum/t/'.$foreign->id)->assertOk()->assertDontSee('使用道具', false);

        $this->apply($owner, $sticky, ['thread_id' => $foreign->id])->assertSessionHasErrors('forum');
        $this->assertSame(2, $this->qty($owner, $sticky));

        $token = PropToken::issue($owner->id, ForumPropAction::Use, $sticky->id);
        $this->post('/forum/props/'.$sticky->id.'/use', ['thread_id' => $thread->id, 'token' => $token])->assertSessionHasNoErrors();
        $this->post('/forum/props/'.$sticky->id.'/use', ['thread_id' => $thread->id, 'token' => $token])->assertSessionHasErrors('forum');
        $this->assertSame(1, $this->qty($owner, $sticky));
        $this->assertTrue($thread->fresh()->isPinned());

        $this->apply($owner, $highlight, ['thread_id' => $thread->id, 'color' => 'x" onclick'])->assertSessionHasErrors('color');
        $this->apply($owner, $highlight, ['thread_id' => $thread->id, 'color' => 'blue'])->assertSessionHasNoErrors();
        $this->apply($owner, $highlight, ['thread_id' => $thread->id, 'color' => 'blue'])->assertSessionHasErrors('forum');
        $this->get('/forum/b/lounge')->assertOk()->assertSee('jf-forum-hl--blue', false);

        $this->apply($owner, $bump, ['thread_id' => $thread->id])->assertSessionHasNoErrors();
        $this->assertTrue($thread->fresh()->last_posted_at->gt(now()->subMinute()));
        $this->assertSame(3, ForumPropLog::query()->where(['customer_id' => $owner->id, 'action' => 'use', 'thread_id' => $thread->id])->count());
        $this->get('/forum/my/props')->assertOk()->assertDontSee('forum_play.', false);
    }

    public function test_rename_and_checkin_cards(): void
    {
        $user = $this->member('oldname');
        $rename = $this->give($user, ForumPropEffect::Rename);
        $checkin = $this->give($user, ForumPropEffect::Checkin, 2);
        $this->login($user);

        $this->apply($user, $rename, ['username' => 'bad name!'])->assertSessionHasErrors('forum');
        $this->apply($user, $rename, ['username' => 'linxi'])->assertSessionHasErrors('forum');
        $this->apply($user, $rename, ['username' => '违禁示例词'])->assertSessionHasErrors('forum');
        $this->assertSame(1, $this->qty($user, $rename));
        $this->apply($user, $rename, ['username' => 'newname'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('forum_profiles', ['customer_id' => $user->id, 'username' => 'newname']);

        $this->login($user);
        $this->apply($user, $checkin)->assertSessionHasErrors('forum');
        ForumProfile::query()->where('customer_id', $user->id)->update(['last_checkin_on' => today()->subDays(2)->toDateString(), 'checkin_streak' => 3]);
        $this->login($user);
        $this->apply($user, $checkin)->assertSessionHasNoErrors();
        $this->apply($user, $checkin)->assertSessionHasErrors('forum');

        $profile = ForumEngagement::checkin(ForumProfile::query()->where('customer_id', $user->id)->firstOrFail());
        $this->assertSame(5, $profile->checkin_streak);
    }

    private function prop(ForumPropEffect $effect): ForumProp
    {
        return ForumProp::query()->where('effect', $effect->value)->firstOrFail();
    }

    private function give(Customer $customer, ForumPropEffect $effect, int $qty = 1): ForumProp
    {
        $prop = $this->prop($effect);
        ForumUserProp::query()->create(['customer_id' => $customer->id, 'prop_id' => $prop->id, 'qty' => $qty]);

        return $prop;
    }

    private function qty(Customer $customer, ForumProp $prop): int
    {
        return (int) ForumUserProp::query()->where(['customer_id' => $customer->id, 'prop_id' => $prop->id])->value('qty');
    }

    private function buy(Customer $customer, ForumProp $prop, int $qty = 1)
    {
        return $this->post('/forum/props/'.$prop->id.'/buy', ['qty' => $qty, 'token' => PropToken::issue($customer->id, ForumPropAction::Buy, $prop->id)]);
    }

    private function apply(Customer $customer, ForumProp $prop, array $data = [])
    {
        return $this->post('/forum/props/'.$prop->id.'/use', [...$data, 'token' => PropToken::issue($customer->id, ForumPropAction::Use, $prop->id)]);
    }

    private function rich(string $name, int $credit, int $exp = 0): Customer
    {
        $customer = $this->member($name);
        ForumRewards::changeCredit($customer->id, $credit, ForumRewards::ADJUST, 'test:'.Str::uuid());
        ForumRewards::awardExp($customer->id, $exp, ForumRewards::ADJUST, 'test:'.Str::uuid());

        return $customer->fresh();
    }

    private function thread(Customer $author, string $title): ForumThread
    {
        Once::flush();
        $profile = ForumProfile::query()->with('group')->where('customer_id', $author->id)->firstOrFail();

        return ForumPosting::createThread($profile, ForumBoards::findBySlug('lounge'), new ForumThreadInput(title: $title, body: '正文内容'));
    }
}
