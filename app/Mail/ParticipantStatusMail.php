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

class ParticipantStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Participant $participant,
        public ?Event $event,
        public string $statusType, // 'approved' or 'rejected'
        public ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        $eventTitle = $this->event?->title ?? 'Wonderful 2026';
        $subject = $this->statusType === 'approved'
            ? "Registration Approved — {$eventTitle}"
            : "Registration Update — {$eventTitle}";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.participant-status',
        );
    }

    public function attachments(): array
    {
        if ($this->statusType === 'approved' && $this->event && !empty($this->event->event_deck_path)) {
            $fullPath = public_path($this->event->event_deck_path);
            if (is_file($fullPath)) {
                return [
                    Attachment::fromPath($fullPath)
                        ->as('Event-Deck-' . ($this->event->slug ?: 'event') . '.' . pathinfo($fullPath, PATHINFO_EXTENSION)),
                ];
            }
        }

        return [];
    }
}
