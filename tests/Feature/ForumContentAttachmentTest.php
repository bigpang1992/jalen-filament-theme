<?php

namespace Tests\Feature;

use App\Enums\Forum\ForumAttachmentType;
use App\Models\Forum\ForumAttachment;
use App\Models\Forum\ForumAttachmentDownload;
use App\Models\Forum\ForumGroup;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Support\Forum\Content\ForumAttachmentFile;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumComposeExtras;
use App\Support\Forum\ForumPosting;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\ForumRewards;
use App\Support\Forum\ForumSettings;
use App\Support\Forum\ForumThreadInput;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\ForumTestCase;

class ForumContentAttachmentTest extends ForumTestCase
{
    public function test_upload_and_paid_download_charges_once(): void
    {
        ForumSettings::save(['attachment_author_percent' => 50]);
        $author = $this->member('att_author');
        $reader = $this->member('att_reader');
        ForumRewards::changeCredit((int) $reader->id, 30, ForumRewards::ADJUST, 'test:att');

        $this->login($author);
        $this->get('/forum/new')->assertOk()->assertSee('name="attachments[]"', false)->assertDontSee('forum_content.', false);
        $thread = $this->postThread(['attachments' => [$this->text('我的 笔记.txt')], 'attachment_cost' => 10]);
        $file = ForumAttachment::query()->where('thread_id', $thread->id)->firstOrFail();

        $this->assertTrue($thread->has_attachment);
        $this->assertSame('我的 笔记.txt', $file->name);
        $this->assertTrue(ForumAttachmentFile::isStoredPath($file->path));
        Storage::disk('local')->assertExists($file->path);

        $authorBefore = ForumRewards::balance((int) $author->id);
        $this->login($reader);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('我的 笔记.txt')->assertDontSee('forum_content.', false);

        $response = $this->post('/forum/attachments/'.$file->id)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame("hello attachment\n", $response->streamedContent());
        $this->post('/forum/attachments/'.$file->id)->assertOk();

        $this->assertSame(20, ForumRewards::balance((int) $reader->id));
        $this->assertSame($authorBefore + 5, ForumRewards::balance((int) $author->id));
        $this->assertSame(1, ForumAttachmentDownload::query()->where('attachment_id', $file->id)->count());
        $this->assertSame(1, $file->fresh()->downloads);
    }

    public function test_download_restrictions(): void
    {
        $author = $this->member('att_owner');
        $this->setExp($author, 100);
        $reader = $this->member('att_guest');

        $this->login($author);
        $thread = $this->postThread(['attachments' => [$this->text('a.txt')], 'attachment_min_exp' => 50]);
        $file = ForumAttachment::query()->where('thread_id', $thread->id)->firstOrFail();
        $this->post('/forum/attachments/'.$file->id)->assertOk();

        $this->login($reader);
        $this->post('/forum/attachments/'.$file->id)->assertSessionHasErrors('forum');

        $this->setExp($reader, 60);
        $file->forceFill(['credit_cost' => 20])->save();
        $this->login($reader);
        $this->post('/forum/attachments/'.$file->id)->assertSessionHasErrors('forum_credits');
        $this->assertFalse(ForumAttachmentDownload::query()->where(['attachment_id' => $file->id, 'customer_id' => $reader->id])->exists());

        $thread->forceFill(['price' => 5, 'preview' => '预览'])->save();
        $this->login($reader);
        $this->post('/forum/attachments/'.$file->id)->assertNotFound();

        auth('shop')->logout();
        $this->post('/forum/attachments/'.$file->id)->assertRedirect(route('front.shop.login'));
    }

    public function test_upload_validation_and_permission(): void
    {
        $author = $this->member('att_check');
        $this->login($author);
        $board = ForumBoards::findBySlug('lounge');
        $base = ['board_id' => $board->id, 'title' => '附件校验', 'body' => '正文'];

        $this->post('/forum/new', [...$base, 'attachments' => [UploadedFile::fake()->createWithContent('x.exe', 'MZ')]])->assertSessionHasErrors('attachments.0');
        $this->post('/forum/new', [...$base, 'attachments' => [UploadedFile::fake()->createWithContent('fake.pdf', 'not a pdf')]])->assertSessionHasErrors('forum');
        $this->post('/forum/new', [...$base, 'attachments' => [$this->text('a.txt')], 'attachment_cost' => 1000])->assertSessionHasErrors('attachment_cost');

        ForumSettings::save(['attachment_max_files' => 1]);
        $this->post('/forum/new', [...$base, 'attachments' => [$this->text('a.txt'), $this->text('b.txt')]])->assertSessionHasErrors('attachments');

        ForumSettings::save(['attachment_max_kb' => 1]);
        $this->post('/forum/new', [...$base, 'attachments' => [UploadedFile::fake()->createWithContent('big.txt', str_repeat('a', 2048))]])->assertSessionHasErrors('attachments.0');

        ForumGroup::query()->update(['can_attach' => false]);
        $this->login($author);
        $this->get('/forum/new')->assertOk()->assertDontSee('name="attachments[]"', false);
        $this->post('/forum/new', [...$base, 'attachments' => [$this->text('a.txt')]])->assertSessionHasErrors('forum');
        $this->assertFalse(ForumThread::query()->where('title', '附件校验')->exists());
    }

    public function test_reply_attachments_and_removal(): void
    {
        $author = $this->member('att_reply');
        $other = $this->member('att_other');
        $this->login($author);
        $thread = $this->postThread();
        $this->assertFalse($thread->has_attachment);

        $this->login($other);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '带附件回复', 'attachments' => [$this->text('r.txt')]])->assertSessionHasNoErrors();
        $reply = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
        $file = ForumAttachment::query()->where('post_id', $reply->id)->firstOrFail();
        $this->assertTrue($thread->fresh()->has_attachment);

        $this->login($author);
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '改', 'remove_attachments' => [$file->id]])->assertSessionHasNoErrors();
        $this->assertNotNull($file->fresh());

        $this->login($other);
        $this->get('/forum/edit/post/'.$reply->id)->assertOk()->assertSee('r.txt')->assertDontSee('forum_content.', false);
        $this->post('/forum/edit/post/'.$reply->id, ['body' => '去掉附件', 'remove_attachments' => [$file->id]])->assertSessionHasNoErrors();
        $this->assertNull($file->fresh());
        $this->assertFalse($thread->fresh()->has_attachment);
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_rollback_removes_written_files(): void
    {
        $author = $this->member('att_rollback');
        $before = Storage::disk('local')->allFiles('forum-attachments');

        try {
            ForumPosting::createThread(ForumProfiles::for($author), ForumBoards::findBySlug('lounge'), new ForumThreadInput(
                title: '回滚附件',
                body: '正文',
                extras: new ForumComposeExtras(attachments: [$this->text('a.txt')], draftId: 999999),
            ));
            $this->fail('expected failure');
        } catch (ValidationException) {
            $this->assertSame($before, Storage::disk('local')->allFiles('forum-attachments'));
        }
        $this->assertFalse(ForumThread::query()->where('title', '回滚附件')->exists());
    }

    public function test_attachment_settings_can_be_edited_without_hurting_buyers(): void
    {
        $author = $this->member('att_editor');
        $this->setExp($author, 100);
        $buyer = $this->member('att_buyer');
        $late = $this->member('att_late');
        ForumRewards::changeCredit((int) $buyer->id, 30, ForumRewards::ADJUST, 'test:att-edit');
        ForumRewards::changeCredit((int) $late->id, 50, ForumRewards::ADJUST, 'test:att-late');

        $this->login($author);
        $thread = $this->postThread(['attachments' => [$this->text('b.txt')], 'attachment_cost' => 10]);
        $file = ForumAttachment::query()->where('thread_id', $thread->id)->firstOrFail();
        $url = '/forum/attachments/'.$file->id.'/settings';
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee($url, false)->assertDontSee('forum_common.', false);

        $this->login($buyer);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertDontSee($url, false);
        $this->post('/forum/attachments/'.$file->id)->assertOk();
        $this->post($url, ['credit_cost' => 0, 'min_exp' => 0])->assertSessionHasErrors('forum');
        $this->assertSame(10, $file->fresh()->credit_cost);

        $this->login($author);
        $this->post($url, ['credit_cost' => ForumSettings::int('attachment_max_cost') + 1, 'min_exp' => 0])->assertSessionHasErrors('forum');
        $this->post($url, ['credit_cost' => 20, 'min_exp' => 111])->assertSessionHasErrors('forum');
        $this->post($url, ['credit_cost' => -1, 'min_exp' => 0])->assertSessionHasErrors('credit_cost');
        $this->post($url, ['credit_cost' => 20, 'min_exp' => 80])->assertSessionHas('forum_ok');
        $this->assertSame([20, 80], [$file->fresh()->credit_cost, $file->fresh()->min_exp]);

        $this->login($buyer);
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee('/forum/attachments/'.$file->id.'"', false);
        $this->post('/forum/attachments/'.$file->id)->assertOk();
        $this->assertSame(20, ForumRewards::balance((int) $buyer->id));

        $this->setExp($late, 90);
        $this->login($late);
        $this->post('/forum/attachments/'.$file->id, ['expected_cost' => 10])->assertSessionHasErrors('forum');
        $this->assertSame(50, ForumRewards::balance((int) $late->id));

        $this->login($this->demo('linxi'));
        $this->post($url, ['credit_cost' => 5, 'min_exp' => 0])->assertSessionHas('forum_ok');
        $this->assertSame(5, $file->fresh()->credit_cost);
    }

    public function test_filename_is_sanitized(): void
    {
        $this->assertSame('passwd.txt', ForumAttachmentFile::cleanName('../../etc/passwd.txt', ForumAttachmentType::Txt));
        $this->assertSame('attachment.txt', ForumAttachmentFile::cleanName('....txt', ForumAttachmentType::Txt));
        $this->assertStringNotContainsString('"', ForumAttachmentFile::cleanName('a"b<c>.txt', ForumAttachmentType::Txt));
    }

    private function postThread(array $extra = []): ForumThread
    {
        $title = '附件主题'.ForumThread::query()->count();
        $this->post('/forum/new', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => $title, 'body' => '正文', ...$extra])->assertSessionHasNoErrors();

        return ForumThread::query()->where('title', $title)->firstOrFail();
    }

    private function text(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "hello attachment\n");
    }

    private function setExp(Customer $customer, int $exp): void
    {
        ForumProfile::query()->where('customer_id', $customer->id)->update(['exp' => $exp]);
    }
}
