<?php

namespace App\Mail;

use App\Content\Homepage;
use App\Support\ApplicationConfirmation;
use App\Support\Audiences;
use App\Support\EditionCalendar;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $applicantName,
        public string $audience,
        public int $editionYear,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We received your Make a Mark application');
    }

    public function content(): Content
    {
        $homepage = app(Homepage::class);

        return new Content(view: 'emails.application-received', with: [
            'confirmation' => ApplicationConfirmation::for(Audiences::find($this->audience), $homepage->editionForYear($this->editionYear), $homepage->site()),
            'calendar' => EditionCalendar::forYear($this->editionYear),
        ]);
    }
}
