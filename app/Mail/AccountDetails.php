<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AccountDetails extends Mailable
{
    public function __construct(public User $user, public string $password)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ' . config('app.name') . ' account');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account');
    }
}
