<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiCs\AiCsChunk;
use App\Models\AiCs\AiCsDocument;
use App\Models\AiCs\AiCsFaq;
use App\Models\Shop\Customer;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Support\AiCs\AiCsDocuments;
use App\Support\AiCs\AiCsRetriever;
use App\Support\AiCs\AiCsSettings;
use App\Support\SiteKind;
use App\Support\SiteRuntime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Tests\TestCase;

class AiCustomerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_hides_widget_and_api(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-jf-cs', false);
        $this->postJson('/cs/session')->assertNotFound();
        $this->postJson('/cs/ask', ['question' => '你好'])->assertNotFound();
    }

    public function test_unconfigured_ai_explains_and_offers_handoff(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $sid = $this->openSession();

        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你们的电话是多少'])
            ->assertOk()
            ->assertJsonPath('unavailable', true)
            ->assertJsonFragment(['answer' => __('front_ai_cs.ai_unavailable')]);
    }

    public function test_public_faq_is_retrieved_into_the_answer(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->readyAi();
        $this->fakeChatEcho();
        AiCsFaq::query()->create([
            'question' => '园区参观要预约吗',
            'answer' => '演示园区参观需提前一天预约，电话 400-000-1979。',
            'is_enabled' => true,
            'sort' => 1,
        ]);

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '园区参观要预约吗',
        ])->assertOk()->json('answer');

        $this->assertStringContainsString('提前一天预约', $answer);
    }

    public function test_guest_cannot_see_orders_and_member_cannot_see_others(): void
    {
        $this->become(SiteKind::SHOP);
        $this->readyAi();
        $this->fakeChatEcho();

        $owner = Customer::query()->create(['name' => '店主甲', 'email' => 'jia@example.com', 'password' => 'Shop@1234']);
        $other = Customer::query()->create(['name' => '店主乙', 'email' => 'yi@example.com', 'password' => 'Shop@1234']);
        Order::query()->create([
            'customer_id' => $owner->id,
            'number' => 'OROWNER1',
            'total_price' => 321.45,
            'status' => 'shipped',
        ]);
        Order::query()->create([
            'customer_id' => $other->id,
            'number' => 'OROTHER9',
            'total_price' => 888.12,
            'status' => 'processing',
        ]);

        $sid = $this->openSession();
        $guest = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '查询订单金额',
        ])->assertOk()->json('answer');
        $this->assertStringNotContainsString('888.12', $guest);
        $this->assertStringNotContainsString('321.45', $guest);
        $this->assertStringContainsString('未登录', $guest);

        $this->actingAs($owner, 'shop');
        Once::flush();
        $this->flushSession();
        $this->actingAs($owner, 'shop');
        $sid = $this->openSession();
        $mine = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '我的订单状态',
        ])->assertOk()->json('answer');
        $this->assertStringContainsString('OROWNER1', $mine);
        $this->assertStringNotContainsString('OROTHER9', $mine);
        $this->assertStringNotContainsString('888.12', $mine);
    }

    public function test_disabled_document_is_not_retrieved(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->readyAi();
        $this->fakeChatEcho();

        $doc = AiCsDocument::query()->create([
            'title' => '内部手册',
            'original_name' => 'manual.txt',
            'stored_path' => 'ai-cs/manual.txt',
            'status' => AiCsDocument::STATUS_READY,
            'is_enabled' => true,
        ]);
        AiCsChunk::query()->create([
            'document_id' => $doc->id,
            'source_type' => 'document',
            'source_id' => $doc->id,
            'source_key' => 'document:'.$doc->id.':0',
            'heading' => '内部手册',
            'body' => '暗号紫金葫芦只写在手册里',
            'is_searchable' => true,
        ]);

        $sid = $this->openSession();
        $hit = (string) $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '紫金葫芦'])->assertOk()->json('answer');
        $this->assertStringContainsString('紫金葫芦', $hit);

        AiCsDocuments::setEnabled($doc, false);
        Once::flush();
        $this->flushSession();
        $sid = $this->openSession();
        $miss = (string) $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '紫金葫芦'])->assertOk()->json('answer');
        $this->assertStringNotContainsString('暗号紫金葫芦只写在手册里', $miss);
        $this->assertStringContainsString('暂无匹配资料', $miss);
    }

    public function test_uploaded_file_is_not_publicly_downloadable(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $file = UploadedFile::fake()->createWithContent('guide.txt', "配送说明\n\n演示仓库工作日发货。");
        $doc = AiCsDocuments::storeUpload($file, '配送指南');

        $this->assertSame(AiCsDocument::STATUS_READY, $doc->status);
        foreach (['/storage/'.$doc->stored_path, '/'.$doc->stored_path, '/ai-cs/'.$doc->original_name] as $url) {
            $download = $this->get($url);
            $this->assertContains($download->status(), [403, 404], $url);
            $this->assertStringNotContainsString('演示仓库工作日发货', $download->getContent());
        }
        $this->assertTrue(Storage::disk('local')->exists($doc->stored_path));
    }

    public function test_ask_is_rate_limited(): void
    {
        $this->become(SiteKind::OFFICIAL);
        config(['ai-cs.ask_per_minute_visitor' => 2, 'ai-cs.ask_per_minute_ip' => 20]);
        $sid = $this->openSession();
        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你好一'])->assertOk();
        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你好二'])->assertOk();
        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你好三'])->assertStatus(429);
    }

    public function test_disabled_cs_hides_entry_and_api(): void
    {
        $this->become(SiteKind::OFFICIAL);
        AiCsSettings::save(['enabled' => false, 'allow_order_lookup' => true]);
        Once::flush();

        $this->get('/')->assertOk()->assertDontSee('data-jf-cs', false);
        $this->postJson('/cs/session')->assertNotFound();
    }

    public function test_desktop_and_mobile_pages_show_widget(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->get('/')->assertOk()->assertSee('data-jf-cs', false)->assertSee('css/front-ai-cs.css', false);
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')
            ->get('/')
            ->assertOk()
            ->assertSee('data-jf-view="mobile"', false)
            ->assertSee('data-jf-cs', false)
            ->assertSee('css/front-mobile-ai-cs.css', false);
    }

    public function test_json_session_body_is_not_treated_as_oversized_upload(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->call('POST', '/cs/session', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_LENGTH' => '2',
        ], '{}')->assertOk()->assertJsonStructure(['sid']);
    }

    public function test_foreign_session_id_is_rejected(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $sid = $this->openSession();
        $this->flushSession();
        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你好'])->assertForbidden();
    }

    public function test_paid_thread_product_text_is_not_indexed(): void
    {
        $this->become(SiteKind::FORUM_SHOP);
        $this->readyAi();
        $this->fakeChatEcho();
        Product::query()->create([
            'name' => '隐藏付费帖商品',
            'slug' => 'forum-thread-99',
            'description' => '这段付费正文暗号青玉案不该出现',
            'is_visible' => true,
            'price' => 9.9,
            'product_kind' => 'paid_thread',
        ]);

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '青玉案',
        ])->assertOk()->json('answer');
        $this->assertStringNotContainsString('这段付费正文暗号青玉案不该出现', $answer);
    }

    public function test_member_order_facts_stay_hidden_after_logout(): void
    {
        $this->become(SiteKind::SHOP);
        $this->readyAi();
        $this->fakeChatEcho();

        $owner = Customer::query()->create(['name' => '店主甲', 'email' => 'jia-logout@example.com', 'password' => 'Shop@1234']);
        Order::query()->create([
            'customer_id' => $owner->id,
            'number' => 'ORLOGOUT1',
            'total_price' => 199.5,
            'status' => 'shipped',
        ]);

        $guestSid = $this->openSession();
        $this->post('/login', [
            'email' => 'jia-logout@example.com',
            'password' => 'Shop@1234',
        ])->assertRedirect();
        Once::flush();

        $this->postJson('/cs/ask', [
            'sid' => $guestSid,
            'question' => '我的订单状态',
        ])->assertOk();

        $this->post('/logout')->assertRedirect();
        Once::flush();

        $history = $this->getJson('/cs/history?sid='.$guestSid)->assertOk()->json('history');
        $blob = json_encode($history, JSON_UNESCAPED_UNICODE) ?: '';
        $this->assertStringNotContainsString('ORLOGOUT1', $blob);
        $this->assertStringNotContainsString('199.5', $blob);
    }

    public function test_unrelated_member_question_does_not_inject_orders(): void
    {
        $this->become(SiteKind::SHOP);
        $this->readyAi();
        $this->fakeChatEcho();

        $owner = Customer::query()->create(['name' => '店主甲', 'email' => 'jia-hours@example.com', 'password' => 'Shop@1234']);
        Order::query()->create([
            'customer_id' => $owner->id,
            'number' => 'ORHOURS1',
            'total_price' => 88.8,
            'status' => 'processing',
        ]);
        $this->actingAs($owner, 'shop');

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '你们几点营业',
        ])->assertOk()->json('answer');

        $this->assertStringNotContainsString('ORHOURS1', $answer);
        $this->assertStringNotContainsString('88.8', $answer);
    }

    public function test_guest_shipping_question_asks_to_login(): void
    {
        $this->become(SiteKind::SHOP);
        $this->readyAi();
        $this->fakeChatEcho();

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '我的快递到哪了',
        ])->assertOk()->json('answer');

        $this->assertStringContainsString('未登录', $answer);
    }

    public function test_deepseek_ask_does_not_call_embeddings(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $row = AiSetting::query()->first() ?? new AiSetting;
        $row->enabled = true;
        $row->provider = 'deepseek';
        $row->base_url = 'https://api.deepseek.com/v1';
        $row->model = 'deepseek-chat';
        $row->timeout = 10;
        $row->setApiKeyPlain('sk-demo-not-real');
        $row->save();
        AiSetting::forgetCurrent();
        $this->fakeChatEcho();

        $sid = $this->openSession();
        $this->postJson('/cs/ask', ['sid' => $sid, 'question' => '你们的电话是多少'])->assertOk();

        Http::assertNotSent(fn ($request): bool => str_contains($request->url(), '/embeddings'));
    }

    public function test_english_locale_does_not_retrieve_chinese_only_chunk(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->readyAi();
        $this->fakeChatEcho();

        AiCsChunk::query()->create([
            'document_id' => null,
            'source_type' => 'faq',
            'source_id' => 9999,
            'source_key' => 'faq:manual-zh:0',
            'heading' => '中文暗号',
            'body' => '中文暗号玄武门只在中文索引',
            'locale' => 'zh_CN',
            'is_searchable' => true,
        ]);

        $sid = (string) $this->postJson('/en/cs/session')->assertOk()->json('sid');
        $answer = (string) $this->postJson('/en/cs/ask', [
            'sid' => $sid,
            'question' => '玄武门',
        ])->assertOk()->json('answer');

        $this->assertStringNotContainsString('中文暗号玄武门只在中文索引', $answer);
    }

    public function test_internal_document_is_not_retrieved(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->readyAi();
        $this->fakeChatEcho();

        $doc = AiCsDocument::query()->create([
            'title' => '内部手册',
            'original_name' => 'internal.txt',
            'stored_path' => 'ai-cs/internal.txt',
            'status' => AiCsDocument::STATUS_READY,
            'is_enabled' => true,
            'is_internal' => true,
        ]);
        AiCsChunk::query()->create([
            'document_id' => $doc->id,
            'source_type' => 'document',
            'source_id' => $doc->id,
            'source_key' => 'document:'.$doc->id.':0',
            'heading' => '内部手册',
            'body' => '内部暗号朱雀灯不能给访客',
            'is_searchable' => true,
        ]);

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '朱雀灯',
        ])->assertOk()->json('answer');

        $this->assertStringNotContainsString('内部暗号朱雀灯不能给访客', $answer);
    }

    public function test_widget_assets_are_in_layout_stacks(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $html = (string) $this->get('/')->assertOk()->getContent();
        $headEnd = strpos($html, '</head>');
        $this->assertNotFalse($headEnd);
        $this->assertStringContainsString('css/front-ai-cs.css', substr($html, 0, $headEnd));
        $this->assertStringContainsString('js/front-ai-cs.js', $html);
        $this->assertStringNotContainsString('<link rel="stylesheet" href="'.asset('css/front-ai-cs.css').'">', substr($html, $headEnd));
    }

    public function test_newer_chunk_beyond_old_scan_window_can_be_retrieved(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $row = AiSetting::query()->first() ?? new AiSetting;
        $row->enabled = true;
        $row->provider = 'openai';
        $row->base_url = 'https://api.openai.com/v1';
        $row->model = 'gpt-4o-mini';
        $row->timeout = 10;
        $row->setApiKeyPlain('sk-demo-not-real');
        $row->save();
        AiSetting::forgetCurrent();
        config(['ai-cs.vector_scan_limit' => 2]);
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/embeddings')) {
                return Http::response([
                    'data' => [
                        ['index' => 0, 'embedding' => [1.0, 0.0]],
                    ],
                ]);
            }
            $messages = $request->data()['messages'] ?? [];
            $last = is_array($messages) ? end($messages) : [];
            $content = is_array($last) ? (string) ($last['content'] ?? 'ok') : 'ok';

            return Http::response([
                'choices' => [
                    ['message' => ['content' => $content]],
                ],
            ]);
        });

        foreach (['旧段甲', '旧段乙', '新段暗号青龙偃月'] as $i => $body) {
            AiCsChunk::query()->create([
                'document_id' => null,
                'source_type' => 'faq',
                'source_id' => $i + 1,
                'source_key' => 'faq:scan:'.$i,
                'heading' => $body,
                'body' => $body,
                'locale' => 'zh_CN',
                'is_searchable' => true,
                'embedding' => $i === 2 ? [1.0, 0.0] : [0.0, 1.0],
            ]);
        }

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '完全不相关的提问词xyz',
        ])->assertOk()->json('answer');

        $this->assertStringContainsString('新段暗号青龙偃月', $answer);
    }

    public function test_older_more_relevant_chunk_is_still_retrieved(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $row = AiSetting::query()->first() ?? new AiSetting;
        $row->enabled = true;
        $row->provider = 'openai';
        $row->base_url = 'https://api.openai.com/v1';
        $row->model = 'gpt-4o-mini';
        $row->timeout = 10;
        $row->setApiKeyPlain('sk-demo-not-real');
        $row->save();
        AiSetting::forgetCurrent();
        config(['ai-cs.vector_scan_limit' => 2]);
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/embeddings')) {
                return Http::response([
                    'data' => [
                        ['index' => 0, 'embedding' => [1.0, 0.0]],
                    ],
                ]);
            }
            $messages = $request->data()['messages'] ?? [];
            $last = is_array($messages) ? end($messages) : [];
            $content = is_array($last) ? (string) ($last['content'] ?? 'ok') : 'ok';

            return Http::response([
                'choices' => [
                    ['message' => ['content' => $content]],
                ],
            ]);
        });

        foreach (['旧段暗号青龙偃月', '新段甲', '新段乙', '新段丙'] as $i => $body) {
            AiCsChunk::query()->create([
                'document_id' => null,
                'source_type' => 'faq',
                'source_id' => $i + 1,
                'source_key' => 'faq:oldscan:'.$i,
                'heading' => $body,
                'body' => $body,
                'locale' => 'zh_CN',
                'is_searchable' => true,
                'embedding' => $i === 0 ? [1.0, 0.0] : [0.0, 1.0],
            ]);
        }

        $sid = $this->openSession();
        $answer = (string) $this->postJson('/cs/ask', [
            'sid' => $sid,
            'question' => '完全不相关的提问词xyz',
        ])->assertOk()->json('answer');

        $this->assertStringContainsString('旧段暗号青龙偃月', $answer);
    }

    public function test_keyword_sql_rank_prefers_stronger_match_and_binds_input(): void
    {
        $this->become(SiteKind::OFFICIAL);
        $this->readyAi();
        $this->fakeChatEcho();
        config(['ai-cs.keyword_scan_limit' => 1, 'ai-cs.retrieve_limit' => 1]);

        AiCsChunk::query()->create([
            'document_id' => null,
            'source_type' => 'faq',
            'source_id' => 1,
            'source_key' => 'faq:rank:old',
            'heading' => '园区参观预约证件',
            'body' => '园区参观须提前预约并携带身份证件暗号朱雀灯',
            'locale' => 'zh_CN',
            'is_searchable' => true,
        ]);
        AiCsChunk::query()->create([
            'document_id' => null,
            'source_type' => 'faq',
            'source_id' => 2,
            'source_key' => 'faq:rank:new',
            'heading' => '参观须知',
            'body' => '园区可以参观',
            'locale' => 'zh_CN',
            'is_searchable' => true,
        ]);

        $hits = AiCsRetriever::search('园区参观预约证件');
        $this->assertNotEmpty($hits);
        $this->assertStringContainsString('暗号朱雀灯', $hits[0]['body']);

        $injected = AiCsRetriever::search("园区' OR 1=1 --");
        $this->assertIsArray($injected);
    }

    private function become(string $kind): void
    {
        SiteRuntime::setKind($kind);
        Once::flush();
        AiCsSettings::save(['enabled' => true, 'allow_order_lookup' => true]);
        Once::flush();
    }

    private function openSession(): string
    {
        return (string) $this->postJson('/cs/session')->assertOk()->json('sid');
    }

    private function readyAi(): void
    {
        $row = AiSetting::query()->first() ?? new AiSetting;
        $row->enabled = true;
        $row->provider = 'custom';
        $row->base_url = 'https://llm.example.com/v1';
        $row->model = 'demo-chat';
        $row->timeout = 10;
        $row->setApiKeyPlain('sk-demo-not-real');
        $row->save();
        AiSetting::forgetCurrent();
    }

    private function fakeChatEcho(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/embeddings')) {
                return Http::response(['error' => 'no'], 404);
            }
            $messages = $request->data()['messages'] ?? [];
            $last = is_array($messages) ? end($messages) : [];
            $content = is_array($last) ? (string) ($last['content'] ?? 'ok') : 'ok';

            return Http::response([
                'choices' => [
                    ['message' => ['content' => $content]],
                ],
            ]);
        });
    }
}
