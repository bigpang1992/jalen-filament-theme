<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopOrderNotice extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $event,
        public string $number,
        public string $totalLabel,
        public string $summary,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->event) {
            'shipped' => __('front.shop.order_mail_shipped', ['number' => $this->number]),
            'payment' => __('forum_common.payment_mail_subject', ['number' => $this->number]),
            default => __('front.shop.order_mail_placed', ['number' => $this->number]),
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.shop-order');
    }
}
