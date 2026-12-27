<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

class AlertMail extends Mailable
{
    public string $stop;

    /** @param array{subject: string, intro: string, rows: list<array{0: string, 1: string, 2: bool}>, button: string, url: string} $d */
    public function __construct(public User $person, public array $d)
    {
        $this->stop = URL::signedRoute('mail.stop', ['id' => $person->id, 'k' => substr(hash('sha256', (string) $person->email), 0, 16)]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->d['subject']);
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => "<{$this->stop}>", 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.alert', text: 'mail.alert-text');
    }
}
