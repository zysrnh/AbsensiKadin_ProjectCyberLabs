<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Participant $participant,
        public string $renderedBody,
        public string $messageType, // 'ticket' or 'reminder'
        public ?Event $event = null,
        public ?string $flyerPath = null,
    ) {}

    public function envelope(): Envelope
    {
        $eventTitle = $this->event?->title ?? 'Wonderful Event';
        $subject = $this->messageType === 'ticket'
            ? "Your QR E-Ticket — {$eventTitle}"
            : "Event Reminder — {$eventTitle}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.event-message');
    }

    public function attachments(): array
    {
        if (!empty($this->flyerPath)) {
            $fullPath = public_path($this->flyerPath);
            if (is_file($fullPath)) {
                return [
                    Attachment::fromPath($fullPath)
                        ->as('Event-Flyer.' . pathinfo($fullPath, PATHINFO_EXTENSION)),
                ];
            }
        }

        return [];
    }
}
