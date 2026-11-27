<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StorefrontContactMessage extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $contactData;
    public $branch;

    /**
     * Create a new message instance.
     */
    public function __construct($contactData, $branch = null)
    {
        $this->contactData = $contactData;
        $this->branch = $branch;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $branchName = $this->branch ? $this->branch->name : 'Your Store';
        return new Envelope(
            subject: 'New Contact Message - ' . $branchName . ': ' . $this->contactData['subject'],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.storefront_contact',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
