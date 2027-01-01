<?php

namespace App\Mail;

use App\Support\WeeklyUpdate;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WeeklyApplicationUpdate extends Mailable
{
    public function __construct(public WeeklyUpdate $update) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Make a Mark applications, '.$this->update->period());
    }

    public function content(): Content
    {
        return new Content(view: 'emails.weekly-application-update');
    }
}
