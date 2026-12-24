<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Undangan Acara</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 28px;">
        <h2 style="margin-top: 0; font-size: 18px; color: #0f172a;">
            {{ $event?->title ?? 'Undangan Kegiatan' }}
        </h2>

        <div style="font-size: 14px; line-height: 1.7; white-space: pre-line; color: #1e293b;">{{ $renderedBody }}</div>

        <div style="margin: 22px 0;">
            <a href="{{ $registrationUrl }}" style="display: inline-block; background-color: #0f172a; color: #ffffff; text-decoration: none; font-weight: bold; font-size: 13px; padding: 11px 20px; border-radius: 8px;">
                Buka Undangan &amp; Daftar
            </a>
        </div>

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;">
        <p style="font-size: 12px; color: #64748b; margin: 0;">
            {{ $event?->organizer ?? 'Panitia Penyelenggara' }}
        </p>
    </div>
</body>
</html>
