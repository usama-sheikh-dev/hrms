<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HrmsEmployeeActivityMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, value: string}>  $detailRows
     */
    public function __construct(
        public string $subjectLine,
        public string $activityKey,
        public string $emailTitle,
        public string $preheaderText,
        public string $greetingName,
        public string $mainHtml,
        public array $detailRows = [],
        public ?string $actorLabel = null,
        public ?string $ctaUrl = null,
        public ?string $ctaLabel = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hrms.employee-activity',
            with: [
                'emailTitle' => $this->emailTitle,
                'preheaderText' => $this->preheaderText,
                'greetingName' => $this->greetingName,
                'mainHtml' => $this->mainHtml,
                'detailRows' => $this->detailRows,
                'actorLabel' => $this->actorLabel,
                'ctaUrl' => $this->ctaUrl,
                'ctaLabel' => $this->ctaLabel,
                'activityKey' => $this->activityKey,
            ],
        );
    }
}
