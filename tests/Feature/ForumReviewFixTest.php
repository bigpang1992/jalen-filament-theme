<?php

namespace Tests\Feature;

use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumBoard;
use App\Models\Forum\ForumDraft;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumImage;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumTag;
use App\Models\Forum\ForumThread;
use App\Models\Forum\ForumThreadPurchase;
use App\Support\Forum\Content\ForumTags;
use App\Support\Forum\ForumAccess;
use App\Support\Forum\ForumActor;
use App\Support\Forum\ForumImageJanitor;
use App\Support\Forum\ForumImages;
use App\Support\Forum\ForumModeration;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use App\Support\Forum\Play\ForumTrash;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\ForumTestCase;

class ForumReviewFixTest extends ForumTestCase
{
    public function test_buyers_keep_access_when_read_requirement_rises(): void
    {
        $thread = ForumThread::query()->where('price', '>', 0)->firstOrFail();
        $buyer = $this->member('keeper');
        ForumThreadPurchase::query()->create([
            'thread_id' => $thread->id,
            'customer_id' => $buyer->id,
            'author_id' => $thread->customer_id,
            'amount' => $thread->price,
            'author_share' => 0,
        ]);
        ForumProfile::query()->where('customer_id', $thread->customer_id)->update(['exp' => 1000]);

        $this->login($thread->author);
        $this->post('/forum/edit/'.$thread->id, [
            'title' => $thread->title,
            'body' => '新正文',
            'price' => $thread->price,
            'preview' => '预览',
            'read_exp' => 500,
        ])->assertSessionHasErrors('forum');
        $this->assertSame(0, (int) $thread->fresh()->read_exp);

        $thread->forceFill(['read_exp' => 500])->save();
        $this->assertTrue(ForumAccess::canReadBody(ForumProfiles::for($buyer), $thread));
    }

    public function test_sold_attachment_cannot_be_removed_and_trash_syncs_flag(): void
    {
        $author = $this->member('fileowner');
        $reader = $this->member('filereader');
        ForumRewards::changeCredit($reader->id, 20, ForumRewards::ADJUST, 'fix:file');
        $this->login($author);
        $this->post('/forum/new', [
            'board_id' => $this->board()->id,
            'title' => '售出附件',
            'body' => '正文',
            'attachments' => [UploadedFile::fake()->createWithContent('a.txt', "hello\n")],
            'attachment_cost' => 5,
        ])->assertSessionHasNoErrors();
        $thread = ForumThread::query()->where('title', '售出附件')->firstOrFail();
        $file = ForumAttachment::query()->where('thread_id', $thread->id)->firstOrFail();

        $this->login($reader);
        $this->post('/forum/attachments/'.$file->id)->assertOk();

        $this->login($author);
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '改', 'remove_attachments' => [$file->id]])->assertSessionHasErrors('forum');
        $this->assertNotNull($file->fresh());

        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '带附件回复', 'attachments' => [UploadedFile::fake()->createWithContent('b.txt', "hello\n")]])->assertSessionHasNoErrors();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $replyFile = ForumAttachment::query()->where('post_id', $reply->id)->firstOrFail();
        $actor = new ForumActor(adminId: 1);
        ForumModeration::applyToPost($reply, ForumModeration::DELETE, $actor);
        ForumTrash::purge($reply->fresh(), $actor);
        Storage::disk('local')->assertMissing($replyFile->path);
        $this->assertTrue($thread->fresh()->has_attachment);
    }

    public function test_restore_keeps_previous_status_and_self_digest_has_no_reward(): void
    {
        ForumSettings::save(['review_mode' => ForumSettings::REVIEW_THREADS]);
        $author = $this->member('pendinguser');
        $thread = ForumPosting::createThread(ForumProfiles::for($author), $this->board(), new ForumThreadInput(title: '待审恢复', body: '正文'));
        $actor = new ForumActor(adminId: 1);
        ForumModeration::applyToThread($thread, ForumModeration::DELETE, $actor);
        ForumTrash::restore($thread->firstPost()->firstOrFail(), $actor);
        $this->assertSame(ForumThread::PENDING, $thread->fresh()->status);

        $moderator = $this->demo('linxi');
        $own = ForumPosting::createThread(ForumProfiles::for($moderator), $this->board(), new ForumThreadInput(title: '版主自己的帖', body: '正文'));
        $before = ForumRewards::balance($moderator->id);
        ForumModeration::moderateThread(ForumProfiles::for($moderator->fresh()), $own, ForumModeration::DIGEST);
        $this->assertTrue($own->fresh()->is_digest);
        $this->assertSame($before, ForumRewards::balance($moderator->id));
    }

    public function test_editing_rechecks_permissions_and_reply_order(): void
    {
        $author = $this->member('editor1');
        $thread = ForumPosting::createThread(ForumProfiles::for($author), $this->board(), new ForumThreadInput(title: '编辑权限', body: '正文'));
        $late = now()->addHour()->startOfSecond();
        ForumThread::query()->whereKey($thread->id)->update(['last_posted_at' => $late]);
        ForumPosting::reply(ForumProfiles::for($author->fresh()), $thread->fresh(), '较早的回复');
        $this->assertTrue($thread->fresh()->last_posted_at->equalTo($late));

        ForumGroup::query()->update(['can_post' => false]);
        $this->login($author);
        $this->post('/forum/edit/'.$thread->id, ['title' => '不能改', 'body' => 'x'])->assertSessionHasErrors('forum');
        $this->assertSame('编辑权限', $thread->fresh()->title);
    }

    public function test_tags_only_count_visible_threads(): void
    {
        $author = $this->member('tagger');
        $this->login($author);
        $this->post('/forum/new', ['board_id' => $this->board()->id, 'title' => '标签一', 'body' => 'x', 'tags' => '可见标签'])->assertSessionHasNoErrors();
        $this->post('/forum/new', ['board_id' => $this->board()->id, 'title' => '标签二', 'body' => 'x', 'tags' => '可见标签, 隐藏标签'])->assertSessionHasNoErrors();
        $second = ForumThread::query()->where('title', '标签二')->firstOrFail();
        ForumModeration::applyToThread($second, ForumModeration::DELETE, new ForumActor(adminId: 1));
        Once::flush();

        $visible = ForumTags::popular(null, 100)->firstWhere('name', '可见标签');
        $this->assertSame(1, (int) $visible->thread_count);
        $hidden = ForumTag::query()->where('name', '隐藏标签')->firstOrFail();
        $this->get('/forum/tags/'.$hidden->id)->assertNotFound();

        ForumTrash::purge($second->firstPost()->firstOrFail(), new ForumActor(adminId: 1));
        $this->assertSame(0, (int) $hidden->fresh()->thread_count);
    }

    public function test_draft_keeps_chosen_board_and_images_are_cleaned(): void
    {
        $author = $this->member('drafter');
        $this->login($author);
        $this->post('/forum/drafts', [
            'board_id' => $this->board()->id,
            'title' => '草稿切换',
            'body' => '草稿',
            'images' => [UploadedFile::fake()->image('d.png', 20, 20)],
        ])->assertSessionHasNoErrors();
        $draft = ForumDraft::query()->where('customer_id', $author->id)->firstOrFail();
        $other = ForumBoard::query()->where('slug', 'reviews')->firstOrFail();
        $this->get('/forum/new?draft='.$draft->id.'&board=reviews')->assertOk()
            ->assertSee('name="board_id" value="'.$other->id.'"', false)
            ->assertSee('draft='.$draft->id, false);

        $this->post('/forum/new', [
            'board_id' => $this->board()->id,
            'title' => '失败上传',
            'body' => '正文',
            'price' => 5,
            'images' => [UploadedFile::fake()->image('f.png', 20, 20)],
        ])->assertSessionHasErrors('forum');
        $this->assertSame(1, ForumImage::query()->where('customer_id', $author->id)->count());

        $orphan = ForumImages::storeBytes($author->id, 'x', 'png');
        $this->travel(2)->days();
        ForumImageJanitor::prune();
        $this->assertSame(1, ForumImage::query()->where('customer_id', $author->id)->count());
        $this->assertFalse(ForumImage::query()->where('token', ForumImages::tokenFrom($orphan))->exists());
    }

    public function test_restricted_board_images_are_not_public(): void
    {
        $author = $this->member('clubimg');
        $club = ForumBoard::query()->where('slug', 'club')->firstOrFail();
        $url = ForumImages::storeBytes($author->id, 'img', 'png');
        ForumPosting::createThread(ForumProfiles::for($author), $club, new ForumThreadInput(title: '会员图', body: "![a]({$url})"));

        $this->get($url)->assertNotFound();
        $this->login($this->member('clubreader'));
        $this->get($url)->assertOk();
    }

    private function board(): ForumBoard
    {
        return ForumBoard::query()->where('slug', 'lounge')->firstOrFail();
    }
}
