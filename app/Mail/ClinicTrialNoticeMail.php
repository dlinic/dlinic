<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClinicTrialNoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public string $subjectLine,
        public string $heading,
        public string $bodyText,
        public string $ctaLabel,
        public string $ctaUrl,
        public string $clinicName = '',
        public string $doctorName = '',
        public ?string $extraNote = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.clinic_trial_notice',
        );
    }
}
