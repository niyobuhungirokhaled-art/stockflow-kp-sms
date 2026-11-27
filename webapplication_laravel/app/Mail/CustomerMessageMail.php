<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CustomerMessageMail extends Mailable
{
    public function __construct(public string $businessName, public string $messageBody, public ?string $replyAddress = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->replyAddress ? [new Address($this->replyAddress, $this->businessName)] : [],
            subject: $this->businessName.' — '.__('customer_messages.email_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.customer-message');
    }
}
