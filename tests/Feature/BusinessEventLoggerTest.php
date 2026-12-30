<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\BillingException;
use App\Exceptions\DomainException;
use App\Exceptions\ForumMediaException;
use App\Support\Shared\BusinessEventLogger;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class BusinessEventLoggerTest extends TestCase
{
    public function test_business_event_logger_writes_structured_payload(): void
    {
        $spy = Log::spy();

        BusinessEventLogger::record('shop', 'order.placed', [
            'order_id' => 42,
            'amount' => 99.5,
        ]);

        $spy->shouldHaveReceived('info')
            ->once()
            ->with('shop.order.placed', [
                'domain' => 'shop',
                'event' => 'order.placed',
                'order_id' => 42,
                'amount' => 99.5,
            ]);

        BusinessEventLogger::record('shop', 'payment.unapplied', ['intent_id' => 7], 'warning');

        $spy->shouldHaveReceived('warning')
            ->once()
            ->with('shop.payment.unapplied', [
                'domain' => 'shop',
                'event' => 'payment.unapplied',
                'intent_id' => 7,
            ]);
    }

    public function test_billing_and_forum_media_exceptions_extend_domain_exception(): void
    {
        $billing = new BillingException('stripe_cashier_not_configured', 503);
        $media = new ForumMediaException('forum_attachment_unreadable', 422);

        $this->assertInstanceOf(DomainException::class, $billing);
        $this->assertTrue($billing->shouldReport());
        $this->assertSame('stripe_cashier_not_configured', $billing->errorCode);

        $this->assertInstanceOf(DomainException::class, $media);
        $this->assertFalse($media->shouldReport());
        $this->assertSame(422, $media->httpStatus);
    }
}
