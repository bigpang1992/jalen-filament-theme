<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ShopPasswordResetMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public string $resetUrl;

    public function __construct(
        public string $email,
        public string $token,
    ) {
        $this->resetUrl = route('front.shop.reset', ['token' => $token, 'email' => $email]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('front.shop.reset_mail_subject'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.shop-password-reset');
    }
}
