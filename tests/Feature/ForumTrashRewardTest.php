<?php

namespace Tests\Feature;

use App\Models\Forum\ForumCreditLog;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\Play\ForumTrash;
use Illuminate\Validation\ValidationException;
use Tests\ForumTestCase;

class ForumTrashRewardTest extends ForumTestCase
{
    public function test_restore_returns_rewards_and_cycles_cannot_be_farmed(): void
    {
        $author = $this->member('trashauthor');
        $thread = $this->thread($author);
        $actor = new ForumActor(customerId: (int) $this->demo('linxi')->id);
        ForumModeration::applyToThread($thread, ForumModeration::DIGEST, $actor);
        $post = $thread->firstPost;
        $earned = $this->wallet($author);
        $this->assertSame(60, $earned[0]);

        for ($round = 0; $round < 3; $round++) {
            ForumModeration::delete($post);
            $this->assertSame([0, 0], $this->wallet($author));
            ForumRewards::clawback(ForumRewards::THREAD, (string) $thread->id);
            $this->assertSame([0, 0], $this->wallet($author));

            ForumTrash::restore($post, $actor);
            $this->assertSame($earned, $this->wallet($author));
            ForumModeration::restoreRewards($thread->fresh(), $post->fresh());
            $this->assertSame($earned, $this->wallet($author));
        }

        try {
            ForumTrash::restore($post, $actor);
            $this->fail('repeated restore should fail');
        } catch (ValidationException) {
            $this->assertSame($earned, $this->wallet($author));
        }
        $this->assertSame(3, ForumCreditLog::query()->where('source_key', 'like', 'restore:thread:'.$thread->id.'%')->count());

        $this->login($author);
        $this->get('/forum/my/credits')->assertOk()->assertSee(__('forum_common.credit_restore'));
    }

    public function test_partial_clawback_only_restores_what_was_taken(): void
    {
        $author = $this->member('spender');
        $post = $this->thread($author)->firstPost;
        ForumRewards::changeCredit((int) $author->id, -7, ForumRewards::ADJUST, 'test:spend');
        $actor = new ForumActor(adminId: 1);

        ForumModeration::delete($post);
        $this->assertSame(0, $this->wallet($author)[0]);
        ForumTrash::restore($post, $actor);
        $this->assertSame(3, $this->wallet($author)[0]);

        ForumRewards::changeCredit((int) $author->id, 20, ForumRewards::ADJUST, 'test:topup');
        ForumModeration::delete($post);
        $this->assertSame(20, $this->wallet($author)[0]);
    }

    public function test_reply_restore_and_disabled_clawback(): void
    {
        $author = $this->member('replier');
        $thread = $this->thread($this->member('host'));
        $this->login($author);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '一条回复'])->assertSessionHasNoErrors();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $earned = $this->wallet($author);
        $actor = new ForumActor(adminId: 1);

        ForumModeration::delete($reply);
        $this->assertSame([0, 0], $this->wallet($author));
        ForumTrash::restore($reply, $actor);
        $this->assertSame($earned, $this->wallet($author));

        ForumSettings::save(['credit_clawback_on_delete' => false]);
        ForumModeration::delete($reply);
        ForumTrash::restore($reply, $actor);
        $this->assertSame($earned, $this->wallet($author));
    }

    private function thread(Customer $author): ForumThread
    {
        $this->login($author);
        $title = '回收奖励'.$author->id;
        $this->post('/forum/new', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => $title, 'body' => '正文'])->assertSessionHasNoErrors();

        return ForumThread::query()->where('title', $title)->firstOrFail();
    }

    /** @return array{0: int, 1: int} */
    private function wallet(Customer $customer): array
    {
        $profile = ForumProfile::query()->where('customer_id', $customer->id)->firstOrFail();

        return [(int) $profile->credit, (int) $profile->exp];
    }
}
