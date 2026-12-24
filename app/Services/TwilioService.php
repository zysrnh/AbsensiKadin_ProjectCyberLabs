<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TwilioService
{
    /**
     * Daftar preset template tombol Twilio (4 default + custom dari settings).
     */
    public static function getButtonTemplates(): array
    {
        $defaultReminderSid = Setting::get('twilio_reminder_template_id', 'HXd5eba0c89c4950f3c1edec3740e25f19');
        $raw = Setting::get('wa_button_templates');

        if (!empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded)) {
                return $decoded;
            }
        }

        return [
            [
                'key' => 'none',
                'label' => 'Tanpa Button (Teks Bebas / Universal)',
                'content_sid' => '',
                'has_buttons' => false,
                'is_universal' => true,
            ],
            [
                'key' => 'yes_no',
                'label' => 'Button: Yes / No (EN)',
                'content_sid' => $defaultReminderSid,
                'has_buttons' => true,
                'is_universal' => false,
            ],
            [
                'key' => 'hadir_berhalangan',
                'label' => 'Button: Hadir / Berhalangan (ID)',
                'content_sid' => '',
                'has_buttons' => true,
                'is_universal' => true,
            ],
            [
                'key' => 'attending_unable',
                'label' => 'Button: Attending / Unable to Attend (EN Formal)',
                'content_sid' => '',
                'has_buttons' => true,
                'is_universal' => true,
            ],
        ];
    }

    /**
     * Sanitize teks agar aman dikirim sebagai 1 variabel Twilio ContentVariables
     * sekaligus bersihkan pembuka/penutup jika masih ada agar tidak dobel.
     */
    public static function sanitizeTemplateVariable(string $text): string
    {
        $clean = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $text);
        $clean = preg_replace('/^\s*(Dear|Halo|Yth\.?)\s+[^\n]*,?\s*\n+/iu', '', $clean);
        $clean = preg_replace('/\n+\s*(Warm regards|Salam hangat|Salam hormat|Terima kasih[^\n]*),?\s*(\n.*)?$/iu', '', (string) $clean);
        $clean = preg_replace("/\n{2,}/", "\n", (string) $clean);

        return trim((string) $clean);
    }

    /**
     * Resolve URL media agar bisa diakses oleh Twilio REST API
     * (Twilio menolak URL localhost / private network)
     */
    public static function resolvePublicMediaUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        // Jika URL masih localhost/127.0.0.1, Twilio API akan gagal men-download file
        // Fallback ke poster placeholder resmi agar simulasi API tetap berhasil di development
        if (str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            return "https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1000&q=80";
        }

        return $url;
    }

    /**
     * Parse template pesan dengan data peserta (Mode Sandbox / Freeform)
     */
    public static function parseTemplate(string $template, Participant $participant): string
    {
        $flyerPath = Setting::get('event_flyer', '');
        $flyerUrl = !empty($flyerPath) ? asset($flyerPath) : route('home');

        $replacements = [
            '{nama}' => $participant->name,
            '{instansi}' => $participant->company ?? '-',
            '{jabatan}' => $participant->position ?? '-',
            '{kode_tiket}' => $participant->qr_token,
            '{link_tiket}' => route('participants.card', $participant->qr_token),
            '{link_flyer}' => $flyerUrl,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Kirim pesan tiket WhatsApp via Twilio untuk satu peserta secara dinamis
     * Mendukung Mode Freeform / Sandbox maupun Mode Content Template (Meta Approved)
     * Serta mendukung opsi MediaUrl kustom (Flyer / QR Code)
     */
    public static function sendTicket(
        Participant $participant, 
        ?string $toPhoneOverride = null, 
        ?string $customTemplate = null,
        ?string $mediaUrlOverride = null
    ): array {
        $mode = Setting::get('twilio_mode', 'freeform');
        $contentSid = Setting::get('twilio_template_id', '');
        $attachQr = Setting::get('wa_attach_qr', '1') === '1';
        $mediaUrl = null;

        if ($mediaUrlOverride !== null) {
            $mediaUrl = ($mediaUrlOverride === 'none' || empty($mediaUrlOverride)) 
                ? null 
                : self::resolvePublicMediaUrl($mediaUrlOverride);
        } elseif ($attachQr) {
            $localQr = route('participants.qr-image', $participant->qr_token);
            if (str_contains($localQr, 'localhost') || str_contains($localQr, '127.0.0.1')) {
                $mediaUrl = "https://api.qrserver.com/v1/create-qr-code/?size=500x500&qzone=4&margin=25&ecc=H&data=" . urlencode($participant->qr_token);
            } else {
                $mediaUrl = $localQr;
            }
        }
        $targetPhone = $toPhoneOverride ?: $participant->phone;

        if ($mode === 'template' && !empty($contentSid)) {
            // Mode Production Meta Template via Twilio Content API (Template Media Image)
            $variables = [
                '1' => (string) $participant->name,
                '2' => (string) $participant->qr_token,
                '3' => (string) ($participant->company ?: '-'),
                '4' => (string) ($participant->position ?: '-'),
                '5' => (string) route('participants.card', $participant->qr_token),
            ];

            return self::send(
                toPhone: $targetPhone,
                message: null,
                mediaUrl: $mediaUrl,
                contentSid: $contentSid,
                contentVariables: $variables
            );
        }

        // Mode Freeform / Sandbox (default)
        $template = $customTemplate ?: Setting::get('wa_template', '');
        $message = self::parseTemplate($template, $participant);

        return self::send(
            toPhone: $targetPhone,
            message: $message,
            mediaUrl: $mediaUrl
        );
    }

    /**
     * Kirim undangan pendaftaran via Twilio (Mendukung Content SID Meta Template 8 Variabel & Lampiran Media Flyer)
     */
    public static function sendInvitation(
        string $toPhone, 
        ?string $name = null, 
        ?string $customMessage = null, 
        ?string $contentSidOverride = null,
        ?string $mediaUrl = null
    ): array {
        $mode = Setting::get('twilio_mode', 'freeform');
        $contentSid = $contentSidOverride ?: Setting::get('twilio_invitation_template_id', '');
        $guestName = $name ?: 'Bapak/Ibu Pimpinan';
        $resolvedMediaUrl = self::resolvePublicMediaUrl($mediaUrl);

        $flyerPath = Setting::get('event_flyer', '');
        $flyerUrl = !empty($flyerPath) ? asset($flyerPath) : route('home');

        if ($mode === 'template' && !empty($contentSid)) {
            $deadlineEnabled = Setting::get('registration_deadline_enabled', '0') === '1';
            $deadlineText = Setting::get('registration_deadline_text', '27 Oktober 2026, 23:59 WIB');
            $deadlineStr = $deadlineEnabled ? $deadlineText : 'Sesuai kuota tersedia';

            $variables = [
                '1' => (string) $guestName,
                '2' => (string) Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact'),
                '3' => (string) Setting::get('event_date', '27 Oktober 2026'),
                '4' => (string) Setting::get('event_time', '15.30 - 19.00 WIB'),
                '5' => (string) Setting::get('event_venue_name', 'SCBD Area'),
                '6' => (string) Setting::get('event_dresscode', 'Batik Formal / Pakaian Bisnis Rapi'),
                '7' => (string) $deadlineStr,
                '8' => (string) route('home'),
            ];

            return self::send(
                toPhone: $toPhone,
                message: null,
                mediaUrl: $resolvedMediaUrl,
                contentSid: $contentSid,
                contentVariables: $variables
            );
        }

        $rawMessage = $customMessage ?: "Yth. Bapak/Ibu {$guestName},\nSilakan mendaftar di " . route('home');
        $finalMessage = str_replace('{link_flyer}', $flyerUrl, $rawMessage);

        return self::send(
            toPhone: $toPhone,
            message: $finalMessage,
            mediaUrl: $resolvedMediaUrl
        );
    }

    /**
     * Kirim pesan reminder via Twilio dengan dukungan link RSVP Yes/No atau Content SID Quick Reply & Lampiran Media Flyer
     */
    public static function sendReminder(
        Participant $participant, 
        ?string $toPhoneOverride = null, 
        ?string $customTemplate = null, 
        ?string $contentSidOverride = null,
        ?string $mediaUrl = null
    ): array {
        $mode = Setting::get('twilio_mode', 'freeform');
        $mode = Setting::get('twilio_mode', 'freeform');
        $targetPhone = $toPhoneOverride ?: $participant->phone;
        $resolvedMediaUrl = self::resolvePublicMediaUrl($mediaUrl);

        $event = $participant->event;
        $eventTitle = $event?->title ?? Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact');
        $eventDate = $event?->date ?? Setting::get('event_date', '27 Oktober 2026');
        $eventTime = $event?->time ?? Setting::get('event_time', '15.30 - 19.00 WIB');
        $eventVenue = $event?->venue_name ?? Setting::get('event_venue_name', 'SCBD Area');
        $eventDresscode = $event?->dresscode ?? Setting::get('event_dresscode', 'Batik Formal / Pakaian Bisnis Rapi');
        $eventOrganizer = $event?->organizer ?? Setting::get('event_organizer', 'Wonderful 2026');

        $flyerPath = $event?->flyer ?: Setting::get('event_flyer', '');
        $flyerUrl = !empty($flyerPath) ? asset($flyerPath) : route('home');

        $defaultReminder = "Halo Bapak/Ibu *{nama}*,\n\n"
            . "Mengingatkan kembali bahwa agenda *{nama_acara}* akan berlangsung pada:\n"
            . "📅 Hari/Tgl: {tanggal}\n"
            . "⏰ Waktu: {waktu}\n"
            . "📍 Tempat: {venue}\n"
            . "👔 Dresscode: {dresscode}\n\n"
            . "Tiket QR Presensi Anda:\n🔗 {link_tiket}\n\n"
            . "Terima kasih atas kerja samanya.\n*Panitia Wonderful 2026*";

        $template = $customTemplate ?: Setting::get('wa_reminder_template', $defaultReminder);

        $replacements = [
            '{nama}' => $participant->name,
            '{nama_acara}' => $eventTitle,
            '{tanggal}' => $eventDate,
            '{waktu}' => $eventTime,
            '{venue}' => $eventVenue,
            '{dresscode}' => $eventDresscode,
            '{kode_tiket}' => $participant->qr_token,
            '{link_tiket}' => route('participants.card', $participant->qr_token),
            '{link_flyer}' => $flyerUrl,
            '{link_konfirmasi_hadir}' => route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'yes']),
            '{link_konfirmasi_batal}' => route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'no']),
        ];

        $message = str_replace(array_keys($replacements), array_values($replacements), $template);

        // Cek pilihan template tombol
        $selectedKeyOrSid = $contentSidOverride ?: '';
        if ($selectedKeyOrSid === 'none') {
            return self::send(
                toPhone: $targetPhone,
                message: $message,
                mediaUrl: $resolvedMediaUrl
            );
        }

        $selectedPreset = collect(self::getButtonTemplates())->first(function ($item) use ($selectedKeyOrSid) {
            return ($item['key'] ?? '') === $selectedKeyOrSid || ($item['content_sid'] ?? '') === $selectedKeyOrSid;
        });

        $contentSid = $selectedPreset
            ? ($selectedPreset['content_sid'] ?? '')
            : ($contentSidOverride ?: Setting::get('twilio_reminder_template_id', ''));
        $isUniversal = (bool) ($selectedPreset['is_universal'] ?? false);

        if ($mode === 'template' && !empty($contentSid)) {
            $variables = $isUniversal
                ? [
                    '1' => (string) $participant->name,
                    '2' => self::sanitizeTemplateVariable($message),
                    '3' => (string) $eventOrganizer,
                ]
                : [
                    '1' => (string) $participant->name,
                    '2' => (string) $eventTitle,
                    '3' => (string) $eventDate,
                    '4' => (string) $eventTime,
                    '5' => (string) $eventVenue,
                    '6' => (string) $eventDresscode,
                    '7' => (string) route('participants.card', $participant->qr_token),
                ];

            return self::send(
                toPhone: $targetPhone,
                message: null,
                mediaUrl: $resolvedMediaUrl,
                contentSid: $contentSid,
                contentVariables: $variables
            );
        }

        return self::send(
            toPhone: $targetPhone,
            message: $message,
            mediaUrl: $resolvedMediaUrl
        );
    }

    /**
     * Kirim pesan WhatsApp via Twilio REST API
     */
    public static function send(
        string $toPhone,
        ?string $message = null,
        ?string $mediaUrl = null,
        ?string $contentSid = null,
        ?array $contentVariables = null
    ): array {
        $sid = Setting::get('twilio_sid') ?: env('TWILIO_SID');
        $token = Setting::get('twilio_token') ?: env('TWILIO_AUTH_TOKEN');
        $from = Setting::get('twilio_from') ?: env('TWILIO_WHATSAPP_FROM', '+14155238886');

        if (!$sid || !$token) {
            return [
                'success' => false,
                'message' => 'Twilio SID atau Auth Token belum dikonfigurasi di Pengaturan WA.',
            ];
        }

        // Format nomor target ke format WhatsApp Twilio (whatsapp:+628xxx)
        $cleanPhone = preg_replace('/[^0-9]/', '', $toPhone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62' . $cleanPhone;
        }

        $to = "whatsapp:+" . $cleanPhone;
        $fromNumber = str_starts_with($from, 'whatsapp:') ? $from : "whatsapp:" . (str_starts_with($from, '+') ? $from : "+{$from}");

        $endpoint = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

        $postData = [
            'From' => $fromNumber,
            'To' => $to,
        ];

        // Jika menggunakan Twilio Content Template SID (Production Meta Template)
        if ($contentSid) {
            $postData['ContentSid'] = $contentSid;
            if (!empty($contentVariables)) {
                $postData['ContentVariables'] = json_encode($contentVariables);
            }
        } else {
            // Freeform Body Text
            $postData['Body'] = $message ?? '';
        }

        // Jika ada lampiran gambar/flyer/QR (MediaUrl dikirim langsung sebagai foto/media WhatsApp)
        if ($mediaUrl) {
            $postData['MediaUrl'] = $mediaUrl;
        }

        try {
            $response = Http::withBasicAuth($sid, $token)
                ->asForm()
                ->timeout(15)
                ->post($endpoint, $postData);

            $result = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Pesan WhatsApp berhasil dikirim ke antrean Twilio!',
                    'sid' => $result['sid'] ?? null,
                    'status' => $result['status'] ?? 'queued',
                ];
            } else {
                $errorMsg = $result['message'] ?? 'Gagal mengirim pesan Twilio.';
                Log::error("Twilio WA Error: " . json_encode($result));
                return [
                    'success' => false,
                    'message' => "Twilio Error ({$response->status()}): {$errorMsg}",
                    'raw' => $result,
                ];
            }
        } catch (\Throwable $e) {
            Log::error("Twilio Exception: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan koneksi ke server Twilio: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim pesan WhatsApp konfirmasi Approval (beserta link Event Deck) atau Penolakan.
     */
    public static function sendApprovalStatusMessage(Participant $participant, string $statusType, ?string $reason = null): array
    {
        $event = $participant->event;
        $eventTitle = $event?->title ?? 'Wonderful 2026';

        if ($statusType === 'approved') {
            $deckUrl = ($event && !empty($event->event_deck_path)) ? asset($event->event_deck_path) : null;
            $message = "Halo Bapak/Ibu *{$participant->name}*,\n\n"
                . "Selamat! Pendaftaran Anda untuk acara *{$eventTitle}* telah *DISETUJUI*.\n\n"
                . "Tanggal: " . ($event?->date ?: '-') . "\n"
                . "Waktu: " . ($event?->time ?: '-') . "\n"
                . "Lokasi: " . ($event?->venue_name ?: '-') . "\n\n"
                . "Tiket QR Presensi Anda:\n🔗 " . route('participants.card', $participant->qr_token) . "\n"
                . ($deckUrl ? "\nEvent Deck:\n📄 {$deckUrl}\n" : '')
                . "\nSampai jumpa di lokasi acara.\n*Panitia {$eventTitle}*";
        } else {
            $message = "Halo Bapak/Ibu *{$participant->name}*,\n\n"
                . "Terima kasih atas ketertarikan Anda pada acara *{$eventTitle}*.\n\n"
                . "Mohon maaf, saat ini pendaftaran Anda *belum dapat kami setujui* karena keterbatasan kuota / kriteria peserta."
                . (!empty($reason) ? "\nCatatan: {$reason}" : '')
                . "\n\nTerima kasih atas pengertiannya.\n*Panitia {$eventTitle}*";
        }

        return self::executeTwilioRequest($participant->phone, $message);
    }
}
