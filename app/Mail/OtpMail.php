<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth.mail_subject'));
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>'.e(__('auth.mail_body', ['code' => $this->code, 'minutes' => 10])).'</p>');
    }
}
