<?php

namespace Tests\Feature;

use App\Models\Forum\ForumImage;
use App\Models\Forum\ForumPost;
use App\Models\Forum\ForumThread;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Support\Forum\ForumBoards;
use App\Support\Forum\ForumContent;
use App\Support\ShopCheckout;
use Illuminate\Http\UploadedFile;
use Tests\ForumTestCase;

class ForumImageTest extends ForumTestCase
{
    public function test_demo_paid_thread_images_are_protected(): void
    {
        $thread = ForumThread::query()->where('price', '>', 0)->firstOrFail();
        $preview = ForumContent::images($thread->preview)[0];
        $body = ForumContent::images($thread->firstPost->body)[0];
        $reply = ForumContent::images($this->reply($thread)->body)[0];

        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($body)->assertNotFound();
        $this->get($reply)->assertNotFound();
        $this->get('/forum/t/'.$thread->id)->assertOk()->assertSee($preview, false)->assertDontSee($body, false);

        $this->actingAs($this->member('guestlike'), 'shop');
        $this->get($body)->assertNotFound();

        $this->actingAs($thread->author, 'shop');
        $this->get($body)->assertOk();
        $this->get($reply)->assertOk();

        $this->actingAs(Customer::query()->where('email', 'linxi@example.com')->firstOrFail(), 'shop');
        $this->get($body)->assertOk();
    }

    public function test_image_access_follows_thread_and_purchase_changes(): void
    {
        $author = $this->member('imager');
        $buyer = $this->member('imgbuyer');
        $replier = $this->member('imgreplier');
        $board = ForumBoards::findBySlug('lounge');

        $this->actingAs($author, 'shop');
        $this->post('/forum/new', [
            'board_id' => $board->id,
            'title' => '带图主题',
            'body' => '正文',
            'images' => [$this->upload('a.png'), $this->upload('b.png')],
        ])->assertSessionHasNoErrors();
        $thread = ForumThread::query()->where('title', '带图主题')->firstOrFail();
        [$first, $second] = ForumContent::images($thread->firstPost->body);
        $this->assertSame(2, ForumImage::query()->where('customer_id', $author->id)->count());

        $this->actingAs($replier, 'shop');
        $this->post('/forum/t/'.$thread->id.'/reply', ['body' => '回帖', 'images' => [$this->upload('c.png')]])->assertSessionHasNoErrors();
        $reply = $this->reply($thread);
        $replyImage = ForumContent::images($reply->body)[0];

        $this->actingAs($buyer, 'shop');
        $this->get($first)->assertOk();
        $this->get($replyImage)->assertOk();

        $this->edit($author, $thread, "付费正文\n\n![a]({$first})", 5, "预览\n\n![b]({$second})");

        $this->actingAs($buyer, 'shop');
        $this->get($first)->assertNotFound();
        $this->get($second)->assertOk();
        $this->get($replyImage)->assertNotFound();

        $this->post('/forum/new', ['board_id' => $board->id, 'title' => '转贴图片', 'body' => "![x]({$first})"])->assertSessionHasNoErrors();
        $this->assertTrue(ForumThread::query()->where('title', '转贴图片')->exists());
        $this->get($first)->assertNotFound();

        $this->post('/forum/t/'.$thread->id.'/buy')->assertRedirect('/checkout');
        $this->post('/checkout', ['payment_method' => 'demo_online'])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->get($first)->assertOk();
        $this->get($replyImage)->assertOk();

        ShopCheckout::cancel($order);
        $this->get($first)->assertNotFound();
        $this->get($replyImage)->assertNotFound();

        $this->actingAs($author, 'shop');
        $this->post('/forum/edit/'.$thread->id, [
            'title' => '带图主题',
            'body' => "换图\n\n![b]({$second})",
            'price' => 5,
            'preview' => '只有文字',
            'images' => [$this->upload('d.png')],
        ])->assertSessionHasNoErrors();
        $added = ForumContent::images($thread->firstPost()->firstOrFail()->body)[1];
        $this->get($first)->assertOk();
        $this->get($added)->assertOk();

        $this->actingAs($buyer, 'shop');
        $this->get($first)->assertNotFound();
        $this->get($second)->assertNotFound();
        $this->get($added)->assertNotFound();

        $this->edit($author, $thread, "免费\n\n![b]({$second})", 0);
        $this->actingAs($buyer, 'shop');
        $this->get($second)->assertOk();
        $this->get($replyImage)->assertOk();

        $this->actingAs($replier, 'shop');
        $this->post('/forum/edit/post/'.$reply->id, ['body' => '去掉图片'])->assertSessionHasNoErrors();
        $this->get($replyImage)->assertOk();
        $this->actingAs($buyer, 'shop');
        $this->get($replyImage)->assertNotFound();
    }

    private function edit(Customer $author, ForumThread $thread, string $body, float $price, ?string $preview = null): void
    {
        $this->actingAs($author, 'shop');
        $this->post('/forum/edit/'.$thread->id, ['title' => $thread->title, 'body' => $body, 'price' => $price, 'preview' => $preview])
            ->assertSessionHasNoErrors();
        $this->assertEquals($price, (float) $thread->fresh()->price);
    }

    private function reply(ForumThread $thread): ForumPost
    {
        return ForumPost::query()->where('thread_id', $thread->id)->where('is_first', false)->firstOrFail();
    }

    private function upload(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 20, 20);
    }
}
