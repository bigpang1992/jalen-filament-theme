<?php

namespace Tests\Feature;

use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumNotification;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumNotifier;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\Social\ForumMentions;
use App\Support\Forum\Social\ForumReaderBatch;
use App\Support\Forum\Social\ForumSocialHooks;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumSocialMentionsTest extends ForumTestCase
{
    private Customer $author;

    private ForumBoard $board;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = $this->member('writer');
        $this->board = ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
    }

    public function test_parser_ignores_emails_and_respects_limit(): void
    {
        $this->assertSame(['muhe', 'qinghe'], ForumMentions::parse('mail me@example.com @muhe 你好@qinghe @muhe @azhe', 2));
        $this->assertSame([], ForumMentions::parse('`@muhe` @'.str_repeat('a', 21), 5));
    }

    public function test_publish_and_edit_notify_once(): void
    {
        $one = $this->member('mention1');
        $two = $this->member('mention2');
        $thread = $this->thread('你好 @mention1 和 @writer');
        $this->assertSame(1, $this->notices($one));
        $this->assertSame(0, $this->notices($this->author));

        ForumPosting::editThread(ForumProfiles::for($this->author), $thread, new ForumThreadInput('标题', '@mention1 @mention2'));
        $this->assertSame(1, $this->notices($one));
        $this->assertSame(1, $this->notices($two));

        ForumSocialHooks::published($thread->fresh(), $thread->firstPost()->firstOrFail());
        $this->assertSame(1, $this->notices($one));
    }

    public function test_mention_limit(): void
    {
        ForumSettings::save(['mention_limit' => 1]);
        $one = $this->member('limit1');
        $two = $this->member('limit2');
        $this->thread('@limit1 @limit2');
        $this->assertSame(1, $this->notices($one));
        $this->assertSame(0, $this->notices($two));

        ForumSettings::save(['mention_limit' => 0]);
        $this->thread('@limit2');
        $this->assertSame(0, $this->notices($two));
    }

    public function test_only_readers_are_notified(): void
    {
        $reader = $this->member('reader_x');
        $thread = $this->thread('付费内容', 10.0);
        $post = $thread->firstPost()->firstOrFail();
        $post->forceFill(['body' => '@reader_x'])->save();
        ForumSocialHooks::edited($thread->fresh(), $post);
        $this->assertSame(0, $this->notices($reader));

        $free = $this->thread('普通内容');
        ForumThread::query()->whereKey($free->id)->update(['read_exp' => 500]);
        $freePost = $free->firstPost()->firstOrFail();
        $freePost->forceFill(['body' => '@reader_x'])->save();
        ForumSocialHooks::edited($free->fresh(), $freePost);
        $this->assertSame(0, $this->notices($reader));

        ForumProfile::query()->where('customer_id', $reader->id)->update(['exp' => 600]);
        ForumSocialHooks::edited($free->fresh(), $freePost);
        $this->assertSame(1, $this->notices($reader));
    }

    public function test_hidden_mentions_are_not_sent(): void
    {
        $reader = $this->member('hidden_x');
        $thread = $this->thread('正文');
        $post = ForumPost::query()->where('thread_id', $thread->id)->firstOrFail();
        $post->body = "正文\n[hide]@hidden_x[/hide]";
        ForumSocialHooks::edited($thread, $post);
        $this->assertSame(0, $this->notices($reader));

        ForumPosting::reply(ForumProfiles::for($reader), $thread, '我来回复');
        ForumSocialHooks::edited($thread, $post);
        $this->assertSame(1, $this->notices($reader));
    }

    public function test_batch_reader_matches_forum_access(): void
    {
        $profiles = ForumProfile::query()->with('group')->get();
        foreach (ForumThread::query()->published()->get() as $thread) {
            Once::flush();
            $expected = $profiles
                ->filter(fn (ForumProfile $p): bool => ForumAccess::canOpenThread($p, $thread) && ForumAccess::canReadBody($p, $thread))
                ->map(fn (ForumProfile $p): int => (int) $p->customer_id)
                ->values()
                ->all();
            $this->assertSame($expected, ForumReaderBatch::readers($thread, $profiles), $thread->title);
        }
    }

    private function thread(string $body, float $price = 0.0): ForumThread
    {
        return ForumPosting::createThread(
            ForumProfiles::for($this->author->fresh()),
            $this->board,
            new ForumThreadInput('标题'.ForumThread::query()->count(), $body, price: $price, preview: $price > 0 ? '预览' : null),
        );
    }

    private function notices(Customer $customer): int
    {
        return ForumNotification::query()->where('customer_id', $customer->id)->where('type', ForumNotifier::MENTION)->count();
    }
}
