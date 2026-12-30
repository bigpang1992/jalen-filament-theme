<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\FrontLocale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class CustomerVerifyEmailMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $email,
        public readonly string $verifyUrl,
        public readonly int $expireHours = 24,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('front.shop.email_verify_subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.customer-verify-email');
    }

    public static function urlLocale(): string
    {
        return FrontLocale::normalize(app()->getLocale());
    }
}
