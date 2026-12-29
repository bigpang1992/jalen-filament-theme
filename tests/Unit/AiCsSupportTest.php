<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\AiCs\AiCsEmbedder;
use App\Support\AiCs\AiCsHandoff;
use App\Support\AiCs\AiCsPrivateFacts;
use App\Support\AiCs\AiCsRetriever;
use Jalen\FilamentTheme\Ai\Models\AiSetting;
use Tests\TestCase;

class AiCsSupportTest extends TestCase
{
    public function test_deepseek_chat_model_does_not_claim_embeddings(): void
    {
        $settings = new AiSetting([
            'enabled' => true,
            'provider' => 'deepseek',
            'base_url' => 'https://api.deepseek.com/v1',
            'model' => 'deepseek-chat',
        ]);
        $settings->setApiKeyPlain('sk-demo-not-real');

        $this->assertFalse(AiCsEmbedder::supported($settings));
    }

    public function test_openai_provider_can_embed(): void
    {
        $settings = new AiSetting([
            'enabled' => true,
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o-mini',
        ]);
        $settings->setApiKeyPlain('sk-demo-not-real');

        $this->assertTrue(AiCsEmbedder::supported($settings));
        $this->assertSame('text-embedding-3-small', AiCsEmbedder::modelName($settings));
    }

    public function test_handoff_ignores_artificial_intelligence_wording(): void
    {
        $this->assertFalse(AiCsHandoff::wantsHuman('什么是人工智能'));
        $this->assertTrue(AiCsHandoff::wantsHuman('请转人工客服'));
        $this->assertFalse(AiCsHandoff::wantsHuman('营业时间', '如需帮助可以联系人工客服入口'));
    }

    public function test_private_lookup_detects_shipping_synonyms(): void
    {
        $this->assertTrue(AiCsPrivateFacts::asksPrivateLookup('我的快递到哪了'));
        $this->assertTrue(AiCsPrivateFacts::asksPrivateLookup('什么时候发货'));
        $this->assertFalse(AiCsPrivateFacts::asksPrivateLookup('你们几点营业'));
    }

    public function test_keyword_tokens_keep_later_chinese_pairs(): void
    {
        $tokens = AiCsRetriever::tokens('请问园区参观要提前预约并且带上身份证件吗');

        $this->assertContains('证件', $tokens);
        $this->assertGreaterThan(12, count($tokens));
    }
}
