<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TestEmail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name') . ' test email');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Your email settings work. ' . e(config('app.name')) . ' can send email.</p>');
    }
}
