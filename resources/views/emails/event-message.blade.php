<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $messageType === 'ticket' ? 'QR E-Ticket' : 'Event Reminder' }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 28px;">
        <h2 style="margin-top: 0; font-size: 18px; color: #0f172a;">
            {{ $event?->title ?? 'Wonderful Event' }}
        </h2>

        <p style="font-size: 14px; line-height: 1.6;">
            Dear <strong>{{ $participant->name }}</strong>,
        </p>

        <div style="font-size: 14px; line-height: 1.7; white-space: pre-line; color: #1e293b;">{{ $renderedBody }}</div>

        <div style="margin: 22px 0;">
            <a href="{{ route('participants.card', $participant->qr_token) }}" style="display: inline-block; background-color: #0f172a; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 11px 20px; border-radius: 8px;">
                Open QR E-Ticket ({{ $participant->qr_token }})
            </a>
        </div>

        @if($messageType === 'reminder')
            <div style="margin: 14px 0; font-size: 13px;">
                <span style="display: block; color: #475569; margin-bottom: 8px;">Quick RSVP Confirmation:</span>
                <a href="{{ route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'yes']) }}" style="display: inline-block; background-color: #059669; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 12px; padding: 8px 14px; border-radius: 6px; margin-right: 8px;">
                    Attending
                </a>
                <a href="{{ route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'no']) }}" style="display: inline-block; background-color: #dc2626; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 12px; padding: 8px 14px; border-radius: 6px;">
                    Unable to Attend
                </a>
            </div>
        @endif

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="font-size: 12px; color: #64748b; margin: 0;">
            Warm regards,<br>
            <strong>{{ $event?->organizer ?? 'Organizing Committee' }}</strong>
        </p>
    </div>
</body>
</html>
