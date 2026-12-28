<?php

namespace Tests\Feature;

use App\Models\Forum\ForumImage;
use App\Models\Forum\ForumImageUsage;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumProfile;
use App\Models\Forum\ForumThread;
use App\Support\Forum\Content\ForumProtectedImages;
use App\Support\Forum\Content\ForumPublicImageSource;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumContent;
use App\Support\Forum\ForumImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\ForumTestCase;

class ForumContentImageTest extends ForumTestCase
{
    private const SITE_IMAGE = '/images/shop/products/block-set.jpg';

    public function test_paid_thread_rewrites_all_image_syntaxes(): void
    {
        $author = $this->member('protector');
        $this->publicImage('pics/one.png', 10);
        $this->publicImage('pics/two.png', 11);
        $this->publicImage('pics/three.png', 12);
        $this->publicImage('pics/four.png', 13);
        $host = rtrim((string) config('app.url'), '/');

        $body = implode("\n\n", [
            '![内联](/storage/pics/one.png "标题")',
            '![绝对]('.$host.'/storage/pics/two.png)',
            '![引用][ref]',
            '![折叠][]',
            '![简写]',
            '![尖括号](<'.self::SITE_IMAGE.'>)',
            "[ref]: /storage/pics/three.png\n[折叠]: /storage/pics/four.png\n[简写]: /storage/pics/one.png",
        ]);

        $this->login($author);
        $thread = $this->thread(['body' => $body, 'price' => 5, 'preview' => '预览']);
        $saved = (string) $thread->firstPost->body;
        $images = ForumContent::images($saved);

        $this->assertCount(5, $images);
        foreach ($images as $src) {
            $this->assertStringStartsWith(ForumImages::URL_PREFIX, $src);
        }
        $this->assertSame(5, ForumImage::query()->where('customer_id', $author->id)->count());
        $this->assertStringContainsString('标题', $saved);

        $this->thread(['body' => '![again](/storage/pics/one.png)', 'price' => 5, 'preview' => '预览']);
        $this->assertSame(5, ForumImage::query()->where('customer_id', $author->id)->count());

        auth('shop')->logout();
        $this->get($images[0])->assertNotFound();
    }

    public function test_invalid_public_images_are_rejected(): void
    {
        $author = $this->member('badimg');
        $this->publicImage('pics/ok.png', 10);
        Storage::disk('public')->put('pics/fake.png', 'not an image');
        Storage::disk('public')->put('pics/huge.png', str_repeat('a', (ForumImages::MAX_KB + 1) * 1024));
        $this->login($author);
        $base = ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => '坏图', 'price' => 5, 'preview' => '预览'];

        foreach (['/storage/pics/missing.png', '/storage/pics/fake.png', '/storage/pics/huge.png', '/images/none.png'] as $src) {
            $this->post('/forum/new', [...$base, 'body' => "![a](/storage/pics/ok.png)\n\n![b]({$src})"])->assertSessionHasErrors('forum');
        }
        $this->assertSame(0, ForumImage::query()->where('customer_id', $author->id)->count());

        $many = [];
        for ($i = 0; $i <= ForumProtectedImages::MAX_IMAGES; $i++) {
            $many[] = "![x](/storage/pics/m{$i}.png)";
        }
        $this->post('/forum/new', [...$base, 'body' => implode("\n\n", $many)])->assertSessionHasErrors('forum');

        $this->assertNull(ForumPublicImageSource::read('/storage/../local/x.png'));
        $this->assertNull(ForumPublicImageSource::read('/storage/pics/./ok.png'));
        $this->assertNull(ForumPublicImageSource::read('/css/front.css'));
        $this->assertNotNull(ForumPublicImageSource::read('/storage/pics/ok.png'));
    }

    public function test_free_thread_keeps_public_images_and_hides_hidden_ones(): void
    {
        $author = $this->member('hideimg');
        $reader = $this->member('hideviewer');
        $this->publicImage('pics/open.png', 10);
        $this->publicImage('pics/secret.png', 14);

        $this->login($author);
        $thread = $this->thread(['body' => "![open](/storage/pics/open.png)\n\n[hide]![s][ref][/hide]\n\n[ref]: /storage/pics/secret.png"]);
        $saved = (string) $thread->firstPost->body;
        $this->assertStringContainsString('![open](/storage/pics/open.png)', $saved);
        $hidden = ForumContent::hiddenImages($saved);
        $this->assertCount(1, $hidden);
        $this->assertStringStartsWith(ForumImages::URL_PREFIX, $hidden[0]);
        $this->assertTrue(ForumImageUsage::query()->where('thread_id', $thread->id)->firstOrFail()->is_hidden);

        $this->get($hidden[0])->assertOk();
        $this->login($reader);
        $this->get($hidden[0])->assertNotFound();
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '回复看图'])->assertSessionHasNoErrors();
        $this->login($reader);
        $this->get($hidden[0])->assertOk();
    }

    public function test_switching_to_protected_rewrites_replies_and_respects_read_exp(): void
    {
        $author = $this->member('switcher');
        $replier = $this->member('switchreply');
        $viewer = $this->member('switchview');
        ForumProfile::query()->where('customer_id', $author->id)->update(['exp' => 100]);
        $this->publicImage('pics/r.png', 10);

        $this->login($author);
        $thread = $this->thread(['body' => '![a](/storage/pics/r.png)']);
        $this->login($replier);
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '![r](/storage/pics/r.png)'])->assertSessionHasNoErrors();
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '缺失 ![gone](/storage/pics/gone.png)'])->assertSessionHasNoErrors();

        $this->login($author);
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => '![a](/storage/pics/r.png)', 'read_exp' => 50])->assertSessionHasNoErrors();

        $replies = ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->orderBy('id')->get();
        $replyImage = ForumContent::images($replies[0]->body)[0];
        $this->assertStringStartsWith(ForumImages::URL_PREFIX, $replyImage);
        $this->assertSame([], ForumContent::images($replies[1]->body));
        $this->assertStringContainsString('缺失', $replies[1]->body);
        $this->assertTrue(ForumImage::query()->where('customer_id', $replier->id)->exists());

        $main = ForumContent::images($thread->firstPost()->firstOrFail()->body)[0];
        $this->login($viewer);
        $this->get($main)->assertNotFound();
        $this->get($replyImage)->assertNotFound();

        ForumProfile::query()->where('customer_id', $viewer->id)->update(['exp' => 50]);
        $this->login($viewer);
        $this->get($main)->assertOk();
        $this->get($replyImage)->assertOk();
    }

    public function test_preview_hidden_image_is_not_public(): void
    {
        $author = $this->member('previmg');
        $image = ForumImages::storeBytes((int) $author->id, $this->png(10), 'png');
        $this->login($author);
        $thread = $this->thread(['body' => '![x]('.$image.')', 'price' => 5, 'preview' => '预览[hide]![x]('.$image.')[/hide]']);
        $this->assertFalse(ForumImageUsage::query()->where('thread_id', $thread->id)->whereNull('post_id')->exists());

        auth('shop')->logout();
        $this->get($image)->assertNotFound();
    }

    private function thread(array $extra): ForumThread
    {
        $title = '图片主题'.ForumThread::query()->count();
        $this->post('/forum/new', ['board_id' => ForumBoards::findBySlug('lounge')->id, 'title' => $title, 'body' => '正文', ...$extra])->assertSessionHasNoErrors();

        return ForumThread::query()->where('title', $title)->firstOrFail();
    }

    private function publicImage(string $path, int $size): void
    {
        Storage::disk('public')->put($path, $this->png($size));
    }

    private function png(int $size): string
    {
        $file = UploadedFile::fake()->image('x.png', $size, $size);

        return (string) $file->getContent();
    }
}
