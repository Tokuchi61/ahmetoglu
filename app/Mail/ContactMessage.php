<?php

namespace App\Mail;

use App\Models\Product;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactMessage extends Mailable
{
    /** @param array{full_name: string, email: string, phone?: ?string, subject: string, message: string} $details */
    public function __construct(public array $details, public ?Product $quoteProduct = null) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->details['email'], $this->details['full_name'])],
            subject: ($this->quoteProduct ? 'Teklif talebi #'.$this->quoteProduct->id.' - ' : 'İletişim formu: ').$this->details['subject'],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-message',
        );
    }
}
