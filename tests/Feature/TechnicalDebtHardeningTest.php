<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\AiCsDocumentException;
use App\Exceptions\DomainException;
use App\Exceptions\SocialAuthException;
use App\Jobs\AiCsReindexJob;
use App\Support\AiCs\AiCsLiveIndex;
use App\Support\Shop\Payment\PaymentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Jalen\FilamentTheme\Ai\Support\ExternalHttpClient;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Tests\TestCase;

final class TechnicalDebtHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_exposes_destructive_db_and_trusted_proxies(): void
    {
        $this->assertIsBool(config('app.allow_destructive_db'));
        $this->assertArrayHasKey('trusted_proxies', config('security'));
        $this->assertNotSame('', FoundationConfig::panelPath());
    }

    public function test_domain_exception_renders_structured_json_with_request_id(): void
    {
        Route::get('/api/_test/domain-error', static function (): never {
            throw new DomainException('sample_conflict', 409, 'Conflict occurred');
        });

        $response = $this->getJson('/api/_test/domain-error', ['X-Request-Id' => 'req-test-123456']);
        $response->assertStatus(409)
            ->assertJson([
                'code' => 'sample_conflict',
                'message' => 'Conflict occurred',
                'request_id' => 'req-test-123456',
            ]);

        $this->assertFalse((new DomainException('bad_input', 422))->shouldReport());
        $this->assertTrue((new DomainException('boom', 500))->shouldReport());
        $this->assertInstanceOf(DomainException::class, new PaymentException('invalid_sig', 403));
        $this->assertInstanceOf(DomainException::class, new SocialAuthException('social_email_required', 422));
        $this->assertInstanceOf(DomainException::class, new AiCsDocumentException('too_large', 422));
    }

    public function test_external_http_client_opens_circuit_breaker_after_consecutive_failures(): void
    {
        Cache::flush();
        ExternalHttpClient::resetBreaker('test.service');
        Http::fake(['*' => Http::response(['error' => 'down'], 503)]);

        for ($i = 0; $i < 5; $i++) {
            $resp = ExternalHttpClient::postJson('test.service', 'https://example.test/api', ['ping' => 1]);
            $this->assertSame(503, $resp->status());
        }

        $this->expectException(\Jalen\FilamentTheme\Ai\Exceptions\AiProviderException::class);
        $this->expectExceptionMessage('external_circuit_open:test.service');
        ExternalHttpClient::postJson('test.service', 'https://example.test/api', ['ping' => 1]);
    }

    public function test_aics_live_index_queues_rebuild_instead_of_blocking_cold_ask(): void
    {
        Cache::flush();
        config(['queue.default' => 'database']);
        Queue::fake();

        AiCsLiveIndex::ensureForAsk();

        Queue::assertPushed(AiCsReindexJob::class);
    }
}
