<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Pendaftaran</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 28px;">
        <h2 style="margin-top: 0; font-size: 18px; color: #0f172a;">
            {{ $event?->title ?? 'Wonderful 2026' }}
        </h2>

        <p style="font-size: 14px; line-height: 1.6;">
            Halo Bapak/Ibu <strong>{{ $participant->name }}</strong>,
        </p>

        @if($statusType === 'approved')
            <p style="font-size: 14px; line-height: 1.6;">
                Selamat! Permohonan pendaftaran Anda sebagai peserta telah <strong>DISETUJUI (Approved)</strong> oleh panitia.
            </p>

            <div style="background-color: #f1f5f9; border-left: 4px solid #0f172a; padding: 14px 16px; margin: 16px 0; font-size: 13px; line-height: 1.6;">
                <div><strong>Tanggal:</strong> {{ $event?->date ?: '-' }}</div>
                <div><strong>Waktu:</strong> {{ $event?->time ?: '-' }}</div>
                <div><strong>Lokasi:</strong> {{ $event?->venue_name ?: '-' }}</div>
                <div><strong>Kode Tiket QR:</strong> {{ $participant->qr_token }}</div>
            </div>

            <p style="font-size: 14px; line-height: 1.6;">
                Anda dapat mengakses Tiket QR Presensi Anda melalui tautan berikut:<br>
                <a href="{{ route('participants.card', $participant->qr_token) }}" style="color: #2563eb; font-weight: bold;">
                    {{ route('participants.card', $participant->qr_token) }}
                </a>
            </p>

            @if($event && !empty($event->event_deck_path))
                <p style="font-size: 13px; color: #475569; line-height: 1.6;">
                    Terlampir juga dokumen <strong>Event Deck</strong> untuk informasi lengkap kegiatan.
                </p>
            @endif
        @else
            <p style="font-size: 14px; line-height: 1.6;">
                Terima kasih telah mengajukan pendaftaran untuk mengikuti acara <strong>{{ $event?->title ?? 'kami' }}</strong>.
            </p>
            <p style="font-size: 14px; line-height: 1.6;">
                Mohon maaf, saat ini permohonan pendaftaran Anda <strong>belum dapat kami setujui</strong> karena keterbatasan kuota / kriteria peserta acara.
            </p>
            @if(!empty($reason))
                <p style="font-size: 13px; color: #475569; background-color: #f8fafc; padding: 10px 14px; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <strong>Catatan Panitia:</strong> {{ $reason }}
                </p>
            @endif
        @endif

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">
        <p style="font-size: 12px; color: #64748b; margin: 0;">
            Salam hangat,<br>
            <strong>{{ $event?->organizer ?? 'Panitia Penyelenggara' }}</strong>
        </p>
    </div>
</body>
</html>
