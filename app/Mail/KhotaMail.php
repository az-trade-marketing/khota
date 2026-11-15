<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** UPDATE-08 W2 one simple Arabic RTL mail (codes, notices). From «خُطى» <no-reply@>, reply-to support@ (config/mail.php). */
class KhotaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $subjectLine, public string $body, public ?string $code = null, public ?string $button = null, public ?string $url = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.khota', text: 'mail.khota-text');
    }
}
