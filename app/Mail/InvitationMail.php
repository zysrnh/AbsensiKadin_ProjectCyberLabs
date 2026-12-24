<?php

namespace App\Mail;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $renderedBody,
        public string $registrationUrl,
        public ?Event $event = null,
        public ?string $flyerPath = null,
    ) {}

    public function envelope(): Envelope
    {
        $eventTitle = $this->event?->title ?? 'Exclusive Event Invitation';

        return new Envelope(subject: "Undangan: {$eventTitle}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation');
    }

    public function attachments(): array
    {
        if (!empty($this->flyerPath)) {
            $fullPath = public_path($this->flyerPath);
            if (is_file($fullPath)) {
                return [
                    Attachment::fromPath($fullPath)
                        ->as('Invitation-Flyer.' . pathinfo($fullPath, PATHINFO_EXTENSION)),
                ];
            }
        }

        return [];
    }
}
