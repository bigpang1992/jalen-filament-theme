<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FrontLeadNotice extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $kindLabel,
        public string $leadName,
        public string $leadEmail,
        public string $leadPhone,
        public string $leadSubject,
        public string $leadMessage,
        public string $source,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '新'.$this->kindLabel.'：'.$this->leadName);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.front-lead');
    }
}
