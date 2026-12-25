<?php

namespace App\Mail;

use App\Models\ClientBill;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The invoice of a bill the admin made, sent to the customer. */
class BillInvoice extends Mailable
{
    public function __construct(public ClientBill $bill)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name') . ': invoice ' . $this->bill->number());
    }

    public function content(): Content
    {
        return new Content(view: 'mail.bill', with: ['summary' => $this->bill->summary()]);
    }
}
