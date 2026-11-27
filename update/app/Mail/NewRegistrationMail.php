<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $business;
    public $owner;

    /**
     * Create a new message instance.
     */
    public function __construct($business, $owner)
    {
        $this->business = $business;
        $this->owner = $owner;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Business Registered: ' . $this->business->name,
        );
    }


    public function content(): Content
    {
        return new Content(
            view: 'emails.new-registration',
        );
    }


    public function attachments(): array
    {
        return [];
    }
}
