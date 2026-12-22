<?php

namespace App\Mail;

use App\Models\Entry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when a top-up is added. The two audiences get separate templates:
 * the client's has no vendor, card or buying rate; the vendor's has no rate or client.
 */
class TopupNotice extends Mailable
{
    public function __construct(public Entry $entry, public string $audience)
    {
    }

    public function envelope(): Envelope
    {
        $amount = \App\Support\Money::usd($this->entry->dollar_cents);

        return new Envelope(subject: $this->audience === 'client'
            ? config('app.name') . ": $amount added to your ad account"
            : config('app.name') . ": $amount charged on your card ····{$this->entry->card_last4}");
    }

    public function content(): Content
    {
        return new Content(view: "mail.topup-{$this->audience}");
    }
}
