<?php

namespace App\Http\Controllers;

use App\Mail\EventMessageMail;
use App\Mail\InvitationMail;
use App\Models\Event;
use App\Models\InvitationGuest;
use App\Models\Participant;
use App\Models\Setting;
use App\Services\ExcelExportService;
use App\Services\ExcelImportService;
use App\Services\TwilioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WaSettingController extends Controller
{
    /**
     * Tampilkan halaman pengaturan template pesan & Twilio
     */
    public function index()
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $twilioMode = Setting::get('twilio_mode', 'template');
        $twilioSid = Setting::get('twilio_sid', env('TWILIO_SID', ''));
        $twilioToken = Setting::get('twilio_token', env('TWILIO_AUTH_TOKEN', ''));
        $twilioFrom = Setting::get('twilio_from', env('TWILIO_WHATSAPP_FROM', '+14155238886'));
        $twilioTemplateId = Setting::get('twilio_template_id', 'HXb5bb1bdad43f0d1d4198c4ae1c8cc5d9');
        $twilioInvitationTemplateId = Setting::get('twilio_invitation_template_id', 'HX55189df5f82668658e0c028e8a3892f1');
        $twilioReminderTemplateId = Setting::get('twilio_reminder_template_id', 'HXd5eba0c89c4950f3c1edec3740e25f19');
        $buttonTemplates = TwilioService::getButtonTemplates();

        return view('admin.wa-settings', compact(
            'twilioMode',
            'twilioSid',
            'twilioToken',
            'twilioFrom',
            'twilioTemplateId',
            'twilioInvitationTemplateId',
            'twilioReminderTemplateId',
            'buttonTemplates'
        ));
    }

    /**
     * Simpan pembaruan pengaturan Twilio & Content SID
     */
    public function update(Request $request)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $request->validate([
            'twilio_mode' => 'required|in:freeform,template',
            'twilio_sid' => 'nullable|string',
            'twilio_token' => 'nullable|string',
            'twilio_from' => 'nullable|string',
            'twilio_template_id' => 'nullable|string',
            'twilio_invitation_template_id' => 'nullable|string',
            'twilio_reminder_template_id' => 'nullable|string',
            'button_templates' => 'nullable|array',
        ]);

        Setting::set('twilio_mode', $request->twilio_mode);
        Setting::set('twilio_sid', $request->twilio_sid);
        Setting::set('twilio_token', $request->twilio_token);
        Setting::set('twilio_from', $request->twilio_from);
        Setting::set('twilio_template_id', $request->twilio_template_id);
        Setting::set('twilio_invitation_template_id', $request->twilio_invitation_template_id);
        Setting::set('twilio_reminder_template_id', $request->twilio_reminder_template_id);

        if ($request->has('button_templates')) {
            $cleaned = [];
            foreach ((array) $request->input('button_templates', []) as $idx => $tpl) {
                $label = trim((string) ($tpl['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $cleaned[] = [
                    'key' => trim((string) ($tpl['key'] ?? ('custom_' . $idx))),
                    'label' => $label,
                    'content_sid' => trim((string) ($tpl['content_sid'] ?? '')),
                    'has_buttons' => ($tpl['key'] ?? '') !== 'none' && !empty($tpl['has_buttons']),
                    'is_universal' => !empty($tpl['is_universal']),
                ];
            }
            if (!empty($cleaned)) {
                Setting::set('wa_button_templates', json_encode($cleaned));
            }
        }

        return redirect()->back()->with('success', 'Konfigurasi kredensial Twilio & Content SID resmi berhasil disimpan!');
    }

    /**
     * Ambil path flyer milik Event yang sedang aktif (tanpa bocor ke event lain)
     */
    private function resolveActiveEventFlyer(): string
    {
        $activeEvent = Event::currentAdminEvent();
        if ($activeEvent) {
            return (string) ($activeEvent->flyer ?? '');
        }

        return (string) Setting::get('event_flyer', '');
    }

    /**
     * Upload Flyer / Gambar Media WhatsApp via AJAX
     */
    public function uploadFlyer(Request $request)
    {
        $request->validate([
            'flyer' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($request->hasFile('flyer')) {
            $file = $request->file('flyer');
            $filename = 'wa_flyer_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destPath = public_path('uploads/flyers');
            if (!file_exists($destPath)) {
                mkdir($destPath, 0755, true);
            }
            $file->move($destPath, $filename);
            $relative = 'uploads/flyers/' . $filename;

            // Simpan ke event aktif jika ada, atau ke settings global jika mode Semua Event
            $activeEvent = Event::currentAdminEvent();
            if ($activeEvent) {
                $activeEvent->update(['flyer' => $relative]);
            } else {
                Setting::set('event_flyer', $relative);
            }

            return response()->json([
                'success' => true,
                'url' => asset($relative),
                'path' => $relative,
                'filename' => $filename,
                'message' => 'Flyer berhasil diunggah dan disimpan sebagai media aktif!',
            ]);
        }

        return response()->json([
            'success' => false, 
            'message' => 'File gambar tidak ditemukan atau tidak valid.'
        ], 400);
    }

    /**
     * Kirim blast pesan undangan pendaftaran via Twilio API
     */
    public function sendInvitation(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'name' => 'nullable|string',
            'message' => 'nullable|string',
            'custom_message' => 'nullable|string',
            'content_sid' => 'nullable|string',
            'attach_flyer' => 'nullable',
            'media_url' => 'nullable|string',
        ]);

        $message = $request->message ?? $request->custom_message;

        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';
        $mediaUrl = null;
        if ($request->filled('media_url')) {
            $mediaUrl = $request->media_url;
        } elseif ($attachFlyer) {
            $flyer = $this->resolveActiveEventFlyer();
            $mediaUrl = !empty($flyer) ? asset($flyer) : null;
        }

        $result = TwilioService::sendInvitation(
            toPhone: $request->phone,
            name: $request->name,
            customMessage: $message,
            contentSidOverride: $request->content_sid,
            mediaUrl: $mediaUrl
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Simpan batas waktu kadaluarsa undangan & pendaftaran
     */
    public function updateInvitationDeadline(Request $request)
    {
        $request->validate([
            'enabled' => 'nullable',
            'registration_deadline' => 'nullable|string',
            'registration_deadline_text' => 'nullable|string',
        ]);

        $enabled = ($request->boolean('enabled') || $request->enabled === '1' || $request->enabled === 1 || $request->enabled === 'true') ? '1' : '0';
        $deadline = $request->registration_deadline ?? '';
        $deadlineText = $request->registration_deadline_text ?? '';

        if (!empty($deadline) && empty($deadlineText)) {
            try {
                $deadlineText = \Carbon\Carbon::parse($deadline)->translatedFormat('d F Y, H:i') . ' WIB';
            } catch (\Throwable $e) {
                $deadlineText = $deadline;
            }
        }

        Setting::set('registration_deadline_enabled', $enabled);
        Setting::set('registration_deadline', $deadline);
        Setting::set('registration_deadline_text', $deadlineText);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan batas kadaluarsa undangan berhasil disimpan!',
            'data' => [
                'enabled' => $enabled === '1',
                'deadline' => $deadline,
                'deadline_text' => $deadlineText,
            ]
        ]);
    }

    /**
     * Kirim pesan uji coba ke nomor tester
     */
    public function testSend(Request $request)
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $request->validate([
            'test_phone' => 'required|string',
        ]);

        $sample = Participant::first() ?? new Participant([
            'name' => 'Tester Wonderful',
            'company' => 'Wonderful',
            'position' => 'Peninjau Sistem',
            'phone' => $request->test_phone,
            'qr_token' => 'KD26-TEST001',
        ]);

        $result = TwilioService::sendTicket($sample, $request->test_phone);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->with('error', $result['message']);
        }
    }

    /**
     * Kirim tiket otomatis via Twilio langsung ke 1 peserta dari Dashboard
     */
    public function blastTwilio(Participant $participant)
    {
        $result = TwilioService::sendTicket($participant);

        if ($result['success']) {
            return redirect()->back()->with('success', "Tiket berhasil dikirim ke WhatsApp {$participant->name} via Twilio!");
        } else {
            return redirect()->back()->with('error', $result['message']);
        }
    }

    /**
     * Ambil daftar preset & saved templates per kategori (invitation | ticket | reminder)
     */
    private function getSavedMessageTemplates(string $type): array
    {
        $presets = match ($type) {
            'invitation' => [
                [
                    'id' => 'preset_en',
                    'name' => 'English — Executive Invitation (Default)',
                    'is_preset' => true,
                    'content' => "You are cordially invited to attend:\n\n📌 *{nama_acara}*\n📅 Date: {tanggal}\n⏰ Time: {waktu}\n📍 Venue: {venue}\n👔 Dress Code: {dresscode}\n\nDue to limited seating, please confirm your registration via the link below:\n🔗 {link_form}\n\n⏳ Registration Deadline: {batas_waktu}",
                ],
                [
                    'id' => 'preset_id',
                    'name' => 'Indonesia — Undangan Resmi',
                    'is_preset' => true,
                    'content' => "Dengan hormat kami mengundang Anda untuk hadir pada kegiatan:\n\n📌 *{nama_acara}*\n📅 Tanggal: {tanggal}\n⏰ Waktu: {waktu}\n📍 Tempat: {venue}\n👔 Dresscode: {dresscode}\n\nMohon kesediaan Bapak/Ibu untuk melakukan registrasi melalui tautan berikut:\n🔗 {link_form}\n\n⏳ Batas Akhir: {batas_waktu}",
                ],
            ],
            'ticket' => [
                [
                    'id' => 'preset_en',
                    'name' => 'English — Official QR E-Ticket (Default)',
                    'is_preset' => true,
                    'content' => "Thank you for confirming your attendance. Here is your official QR E-Ticket:\n\n🔗 {link_tiket}\n\nTicket Code: *{kode_tiket}*\nCompany: {instansi}\nRole: {jabatan}\n\nPlease present this QR Code at the registration desk upon arrival.",
                ],
                [
                    'id' => 'preset_id',
                    'name' => 'Indonesia — Tiket QR Resmi',
                    'is_preset' => true,
                    'content' => "Berikut adalah tiket presensi QR Code resmi Anda:\n\n🔗 {link_tiket}\n\nKode Tiket: *{kode_tiket}*\nInstansi: {instansi}\nJabatan: {jabatan}\n\nSilakan tunjukkan QR Code kepada petugas saat tiba di lokasi acara.",
                ],
            ],
            default => [
                [
                    'id' => 'preset_en',
                    'name' => 'English — Event Reminder (Default)',
                    'is_preset' => true,
                    'content' => "This is a friendly reminder for *{nama_acara}*:\n📅 Date: {tanggal}\n⏰ Time: {waktu}\n📍 Venue: {venue}\n👔 Dress Code: {dresscode}\n\nYour E-Ticket QR:\n🔗 {link_tiket}\n\nPlease confirm your attendance:\n✅ Attending: {link_konfirmasi_hadir}\n❌ Unable to Attend: {link_konfirmasi_batal}",
                ],
                [
                    'id' => 'preset_id',
                    'name' => 'Indonesia — Pengingat Acara',
                    'is_preset' => true,
                    'content' => "Mengingatkan kembali bahwa acara *{nama_acara}* akan berlangsung pada:\n📅 Tanggal: {tanggal}\n⏰ Waktu: {waktu}\n📍 Tempat: {venue}\n👔 Dresscode: {dresscode}\n\nTiket QR Anda:\n🔗 {link_tiket}\n\nKonfirmasi kehadiran:\n✅ Hadir: {link_konfirmasi_hadir}\n❌ Berhalangan: {link_konfirmasi_batal}",
                ],
            ],
        };

        $rawCustom = Setting::get("wa_saved_templates_{$type}", '[]');
        $custom = json_decode($rawCustom, true);
        if (!is_array($custom)) {
            $custom = [];
        }

        return array_merge($presets, $custom);
    }

    /**
     * Simpan template pesan custom baru (AJAX)
     */
    public function saveCustomMessageTemplate(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:invitation,ticket,reminder',
            'name' => 'required|string|max:120',
            'content' => 'required|string',
        ]);

        $key = "wa_saved_templates_{$validated['type']}";
        $existing = json_decode(Setting::get($key, '[]'), true);
        if (!is_array($existing)) {
            $existing = [];
        }

        $newItem = [
            'id' => 'custom_' . uniqid(),
            'name' => trim($validated['name']),
            'is_preset' => false,
            'content' => $validated['content'],
        ];

        $existing[] = $newItem;
        Setting::set($key, json_encode($existing));

        return response()->json([
            'success' => true,
            'template' => $newItem,
            'message' => "Template \"{$newItem['name']}\" berhasil disimpan.",
        ]);
    }

    /**
     * Hapus template pesan custom (AJAX)
     */
    public function deleteCustomMessageTemplate(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:invitation,ticket,reminder',
            'id' => 'required|string',
        ]);

        $key = "wa_saved_templates_{$validated['type']}";
        $existing = json_decode(Setting::get($key, '[]'), true);
        if (!is_array($existing)) {
            $existing = [];
        }

        $filtered = array_values(array_filter($existing, fn ($item) => ($item['id'] ?? '') !== $validated['id']));
        Setting::set($key, json_encode($filtered));

        return response()->json([
            'success' => true,
            'message' => 'Template berhasil dihapus.',
        ]);
    }

    /**
     * Tampilkan halaman khusus pembuatan & pengiriman undangan pendaftaran
     */
    public function invitationPage()
    {
        $savedTemplates = $this->getSavedMessageTemplates('invitation');
        $defaultInvitationTemplate = $savedTemplates[0]['content'];

        $invitationTemplate = Setting::get('wa_invitation_template', $defaultInvitationTemplate);
        $invitationTemplate = str_replace([
            'Kamar Dagang dan Industri (KADIN) Indonesia',
            'Panitia KADIN Indonesia 2026',
            'Panitia KADIN 2026',
            'KADIN Indonesia 2026',
            'KADIN Indonesia',
            'Menara Kadin Indonesia',
            'Panitia C LEVEL Indonesia 2026',
            'C LEVEL Indonesia 2026',
            'C LEVEL Indonesia',
            'Grand Ballroom C LEVEL Indonesia',
        ], [
            'Wonderful',
            'Panitia Wonderful 2026',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful',
            'SCBD Area',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful',
            'SCBD Area',
        ], $invitationTemplate);
        
        $deadlineEnabled = Setting::get('registration_deadline_enabled', '0') === '1';
        $deadlineDatetime = Setting::get('registration_deadline', '2026-10-27T23:59');
        $deadlineText = Setting::get('registration_deadline_text', '27 Oktober 2026, 23:59 WIB');

        $deadlineSettings = [
            'enabled' => $deadlineEnabled,
            'deadline' => $deadlineDatetime,
            'deadline_text' => $deadlineText,
        ];

        $eventFlyer = $this->resolveActiveEventFlyer();
        $eventFlyerUrl = !empty($eventFlyer) ? asset($eventFlyer) : '';

        $activeEvent = Event::currentAdminEvent();
        $fallbackEvent = $activeEvent ?? Event::defaultPublicEvent();

        $eventSettings = [
            'nama_acara' => $fallbackEvent?->title ?? Setting::get('event_title', 'The Executive Roundtable'),
            'tanggal' => $fallbackEvent?->date ?? Setting::get('event_date', '27 Oktober 2026'),
            'waktu' => $fallbackEvent?->time ?? Setting::get('event_time', '15.30 - 19.00 WIB'),
            'venue' => $fallbackEvent?->venue_name ?? Setting::get('event_venue_name', 'SCBD Area'),
            'dresscode' => $fallbackEvent?->dresscode ?? Setting::get('event_dresscode', 'By invitation only'),
            'link_form' => $fallbackEvent ? route('events.show', $fallbackEvent->slug) : route('participants.invitation'),
            'batas_waktu' => $deadlineEnabled ? $deadlineText : 'Sesuai kuota tersedia',
            'link_flyer' => $eventFlyerUrl ?: ($fallbackEvent ? route('events.show', $fallbackEvent->slug) : route('home')),
        ];

        $participants = Participant::when($activeEvent, fn ($q) => $q->where('event_id', $activeEvent->id))->latest()->get();
        $invitationGuests = InvitationGuest::when($activeEvent, fn ($q) => $q->where('event_id', $activeEvent->id))->latest()->get();
        $guestIndustries = $invitationGuests->pluck('industry')
            ->merge($participants->pluck('industry'))
            ->filter(fn ($v) => !empty($v) && $v !== '-')
            ->unique()
            ->sort()
            ->values();
        $contentSidInvitation = Setting::get('twilio_invitation_template_id', '');

        return view('admin.invitation', compact(
            'invitationTemplate', 
            'savedTemplates',
            'eventSettings', 
            'participants', 
            'invitationGuests',
            'guestIndustries',
            'deadlineSettings', 
            'contentSidInvitation',
            'eventFlyer',
            'eventFlyerUrl'
        ));
    }

    /**
     * Tambah satu calon tamu undangan baru
     */
    public function storeInvitationGuest(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:35',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'industry' => 'nullable|string|max:255',
            'sub_industry' => 'nullable|string|max:255',
        ]);

        $targetEventId = Event::currentAdminEvent()?->id ?? Event::defaultPublicEvent()?->id;

        $guest = InvitationGuest::create([
            'event_id' => $targetEventId,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'company' => $validated['company'] ?: '-',
            'position' => $validated['position'] ?: '-',
            'industry' => $validated['industry'] ?? null,
            'sub_industry' => $validated['sub_industry'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Calon tamu berhasil ditambahkan.',
            'guest' => $guest,
        ]);
    }

    /**
     * Download Template Excel (.xlsx) untuk Import Calon Tamu Undangan
     */
    public function downloadGuestsTemplate(ExcelExportService $exporter)
    {
        $headers = ['Nama Lengkap', 'No. HP / WhatsApp', 'Email', 'Perusahaan', 'Jabatan', 'Industri', 'Sub-Industri'];
        $sampleRows = [
            ['Budi Santoso', '081234567890', 'budi@nusantara.co.id', 'PT Nusantara Digital', 'Chief Executive Officer', 'Technology', 'Enterprise Software'],
            ['Siti Rahmawati', '6281398765432', 'siti@mandala.id', 'Mandala Capital', 'Managing Director', 'Financial Services', 'Venture Capital'],
        ];

        return $exporter->streamXlsx('template_import_calon_tamu.xlsx', $headers, $sampleRows);
    }

    /**
     * Export Data Calon Tamu Undangan ke Excel (.xlsx)
     */
    public function exportGuestsExcel(Request $request, ExcelExportService $exporter)
    {
        $activeEvent = Event::currentAdminEvent();
        $query = InvitationGuest::query();
        if ($activeEvent) {
            $query->where('event_id', $activeEvent->id);
        }

        if ($request->filled('industry')) {
            $query->where('industry', $request->input('industry'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $headers = ['No', 'Nama Lengkap', 'No. HP / WhatsApp', 'Email', 'Perusahaan', 'Jabatan', 'Industri', 'Sub-Industri', 'Status Undangan', 'Waktu Kirim'];

        $rowsGenerator = (function () use ($query) {
            $no = 1;
            foreach ($query->latest()->cursor() as $guest) {
                yield [
                    $no++,
                    $guest->name,
                    $guest->phone,
                    $guest->email ?? '-',
                    $guest->company ?? '-',
                    $guest->position ?? '-',
                    $guest->industry ?? '-',
                    $guest->sub_industry ?? '-',
                    $guest->status === 'sent' ? 'Terkirim' : 'Pending',
                    $guest->sent_at ? $guest->sent_at->format('d/m/Y H:i') : '-',
                ];
            }
        })();

        return $exporter->streamXlsx('database_calon_tamu_' . date('Y-m-d_His') . '.xlsx', $headers, $rowsGenerator);
    }

    /**
     * Preview Upload File Excel/CSV Calon Tamu & Auto-Detect Kolom
     */
    public function previewGuestsImport(Request $request, ExcelImportService $importer)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,ods,txt|max:20480',
        ]);

        try {
            $temp = $importer->storeTempFile($request->file('file'));
            $preview = $importer->parsePreview($temp['path'], $temp['extension']);

            return response()->json([
                'success' => true,
                'temp_token' => $temp['token'],
                'extension' => $temp['extension'],
                'headers' => $preview['headers'],
                'mapping' => $preview['mapping'],
                'preview_rows' => $preview['preview_rows'],
                'total_rows' => $preview['total_rows'],
                'target_fields' => ExcelImportService::TARGET_FIELDS,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Eksekusi Import File Excel/CSV Calon Tamu ke Database (Batch Insert Ringan)
     */
    public function commitGuestsImport(Request $request, ExcelImportService $importer)
    {
        $validated = $request->validate([
            'temp_token' => 'required|string',
            'extension' => 'required|string',
            'mapping' => 'required|array',
        ]);

        $filePath = null;
        try {
            $filePath = $importer->resolveTempFile($validated['temp_token'], $validated['extension']);
            $targetEventId = Event::currentAdminEvent()?->id ?? Event::defaultPublicEvent()?->id;

            // Ambil key duplikat yang sudah ada di event aktif agar skip duplikat cepat O(1)
            $existingPhones = [];
            $existingEmails = [];
            foreach (InvitationGuest::where('event_id', $targetEventId)->select('phone', 'email')->cursor() as $existing) {
                $pKey = $importer->normalizePhoneKey($existing->phone);
                if ($pKey !== '') {
                    $existingPhones[$pKey] = true;
                }
                if (!empty($existing->email)) {
                    $existingEmails[strtolower(trim($existing->email))] = true;
                }
            }

            $batch = [];
            $imported = 0;
            $skipped = 0;
            $now = now();

            foreach ($importer->streamMappedRows($filePath, $validated['extension'], $validated['mapping']) as $row) {
                $phone = trim($row['phone']);
                $email = trim($row['email']);
                $name = trim($row['name']);

                // Minimal harus punya nomor HP atau email
                if ($phone === '' && $email === '') {
                    $skipped++;
                    continue;
                }

                $pKey = $importer->normalizePhoneKey($phone);
                $eKey = strtolower($email);

                if (($pKey !== '' && isset($existingPhones[$pKey])) || ($eKey !== '' && isset($existingEmails[$eKey]))) {
                    $skipped++;
                    continue;
                }

                if ($pKey !== '') {
                    $existingPhones[$pKey] = true;
                }
                if ($eKey !== '') {
                    $existingEmails[$eKey] = true;
                }

                $batch[] = [
                    'event_id' => $targetEventId,
                    'name' => $name !== '' ? $name : 'Bapak/Ibu Pimpinan',
                    'phone' => $phone !== '' ? $phone : '-',
                    'email' => $email !== '' ? $email : null,
                    'company' => trim($row['company']) !== '' ? trim($row['company']) : '-',
                    'position' => trim($row['position']) !== '' ? trim($row['position']) : '-',
                    'industry' => trim($row['industry']) !== '' ? trim($row['industry']) : null,
                    'sub_industry' => trim($row['sub_industry']) !== '' ? trim($row['sub_industry']) : null,
                    'status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $imported++;

                if (count($batch) >= 500) {
                    InvitationGuest::insert($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                InvitationGuest::insert($batch);
            }

            return response()->json([
                'success' => true,
                'imported_count' => $imported,
                'skipped_count' => $skipped,
                'message' => "Berhasil mengimport {$imported} calon tamu" . ($skipped > 0 ? " ({$skipped} baris dilewati karena kosong/duplikat)." : '.'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } finally {
            if ($filePath) {
                $importer->deleteTempFile($filePath);
            }
        }
    }

    /**
     * Import / Paste massal banyak kontak calon tamu undangan
     */
    public function importInvitationGuests(Request $request)
    {
        $request->validate([
            'raw_contacts' => 'required|string',
        ]);

        $lines = preg_split('/\r\n|\r|\n/', $request->raw_contacts);
        $imported = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;

            // Split by tab, comma, semicolon, or pipe
            $parts = preg_split('/[\t,;|]/', $line);
            $parts = array_map('trim', $parts);
            $parts = array_values(array_filter($parts, fn($p) => $p !== ''));

            if (empty($parts)) continue;

            $name = '';
            $phone = '';
            $company = '-';
            $position = '-';

            // Identify parts
            foreach ($parts as $p) {
                $digits = preg_replace('/[^0-9]/', '', $p);
                // If it looks like a phone number and we don't have phone yet
                if (strlen($digits) >= 8 && empty($phone) && (str_starts_with($digits, '0') || str_starts_with($digits, '62') || str_starts_with($digits, '8'))) {
                    $phone = $p;
                } elseif (empty($name)) {
                    $name = $p;
                } elseif ($company === '-') {
                    $company = $p;
                } elseif ($position === '-') {
                    $position = $p;
                }
            }

            // Fallback if phone wasn't detected by prefix rule
            if (empty($phone)) {
                foreach ($parts as $p) {
                    $digits = preg_replace('/[^0-9]/', '', $p);
                    if (strlen($digits) >= 8) {
                        $phone = $p;
                        break;
                    }
                }
            }

            // Fallback if name is empty
            if (empty($name)) {
                $name = 'Bapak/Ibu Pimpinan';
            }

            if (!empty($phone)) {
                InvitationGuest::create([
                    'name' => $name,
                    'phone' => $phone,
                    'company' => $company ?: '-',
                    'position' => $position ?: '-',
                    'status' => 'pending',
                ]);
                $imported++;
            }
        }

        return response()->json([
            'success' => $imported > 0,
            'imported_count' => $imported,
            'message' => "Berhasil menyimpan {$imported} kontak calon tamu undangan.",
        ]);
    }

    /**
     * Hapus satu calon tamu undangan
     */
    public function destroyInvitationGuest(InvitationGuest $guest)
    {
        $guest->delete();

        return response()->json([
            'success' => true,
            'message' => 'Calon tamu berhasil dihapus.',
        ]);
    }

    /**
     * Kirim undangan pendaftaran massal (bulk blast) via Twilio ke tamu terpilih
     */
    public function sendBulkInvitation(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'target_type' => 'nullable|string', // 'guest' or 'participant'
            'custom_message' => 'nullable|string',
            'content_sid' => 'nullable|string',
            'attach_flyer' => 'nullable',
            'media_url' => 'nullable|string',
        ]);

        $targetType = $request->get('target_type', 'guest');
        if ($targetType === 'participant') {
            $recipients = Participant::whereIn('id', $request->ids)->get();
        } else {
            $recipients = InvitationGuest::whereIn('id', $request->ids)->get();
        }

        if ($recipients->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada tamu yang dipilih.',
            ], 400);
        }

        $defaultInvitationTemplate = "Yth. Bapak/Ibu *{nama}*,\n\n"
            . "Wonderful dengan hormat mengundang Anda untuk hadir pada kegiatan eksklusif:\n\n"
            . "📌 *{nama_acara}*\n"
            . "📅 Tanggal: {tanggal}\n"
            . "⏰ Waktu: {waktu}\n"
            . "📍 Tempat: {venue}\n"
            . "👔 Dresscode: {dresscode}\n\n"
            . "Mengingat kuota tempat terbatas, mohon kesediaan Bapak/Ibu untuk mengisi formulir kehadiran melalui tautan resmi berikut:\n"
            . "🔗 {link_form}\n\n"
            . "⏳ Batas Akhir Konfirmasi: {batas_waktu}\n\n"
            . "Terima kasih atas perhatian dan kerja sama Bapak/Ibu.\n\n"
            . "Salam hormat,\n*Panitia Wonderful 2026*";

        $template = $request->filled('custom_message') 
            ? $request->custom_message 
            : Setting::get('wa_invitation_template', $defaultInvitationTemplate);

        $activeEvent = Event::currentAdminEvent() ?? Event::defaultPublicEvent();
        $eventTitle = $activeEvent?->title ?? Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact');
        $eventDate = $activeEvent?->date ?? Setting::get('event_date', '27 Oktober 2026');
        $eventTime = $activeEvent?->time ?? Setting::get('event_time', '15.30 - 19.00 WIB');
        $eventVenue = $activeEvent?->venue_name ?? Setting::get('event_venue_name', 'SCBD Area');
        $eventDresscode = $activeEvent?->dresscode ?? Setting::get('event_dresscode', 'By invitation only. Kindly confirm your attendance with the GWI team');
        $linkForm = $activeEvent ? route('events.show', $activeEvent->slug) : route('home');

        $flyerPath = $this->resolveActiveEventFlyer();
        $flyerUrl = !empty($flyerPath) ? asset($flyerPath) : $linkForm;

        $deadlineEnabled = Setting::get('registration_deadline_enabled', '0') === '1';
        $deadlineText = Setting::get('registration_deadline_text', '27 Oktober 2026, 23:59 WIB');
        $batasWaktu = $deadlineEnabled ? $deadlineText : 'Sesuai kuota tersedia';

        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';
        $mediaUrl = null;
        if ($request->filled('media_url')) {
            $mediaUrl = $request->media_url;
        } elseif ($attachFlyer) {
            $mediaUrl = !empty($flyerPath) ? asset($flyerPath) : null;
        }

        $sentCount = 0;
        $failCount = 0;

        foreach ($recipients as $recipient) {
            $msg = str_replace([
                '{nama}',
                '{nama_acara}',
                '{tanggal}',
                '{waktu}',
                '{venue}',
                '{dresscode}',
                '{link_form}',
                '{batas_waktu}',
                '{kadaluarsa}',
                '{link_flyer}',
            ], [
                $recipient->name,
                $eventTitle,
                $eventDate,
                $eventTime,
                $eventVenue,
                $eventDresscode,
                $linkForm,
                $batasWaktu,
                $batasWaktu,
                $flyerUrl,
            ], $template);

            $result = TwilioService::sendInvitation(
                toPhone: $recipient->phone,
                name: $recipient->name,
                customMessage: $msg,
                contentSidOverride: $request->content_sid,
                mediaUrl: $mediaUrl
            );

            if ($result['success']) {
                $sentCount++;
                if ($targetType === 'guest' && $recipient instanceof InvitationGuest) {
                    $recipient->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                }
            } else {
                $failCount++;
            }
        }

        return response()->json([
            'success' => $sentCount > 0,
            'sent_count' => $sentCount,
            'fail_count' => $failCount,
            'message' => "Blast selesai: {$sentCount} undangan berhasil dikirim via Twilio." . ($failCount > 0 ? " ({$failCount} gagal)." : ""),
        ]);
    }

    /**
     * Kirim undangan pendaftaran massal via Email ke kontak terpilih
     */
    public function sendBulkEmailInvitation(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'target_type' => 'nullable|string',
            'custom_message' => 'nullable|string',
            'attach_flyer' => 'nullable',
        ]);

        $targetType = $request->get('target_type', 'guest');
        $recipients = $targetType === 'participant'
            ? Participant::whereIn('id', $request->ids)->get()
            : InvitationGuest::whereIn('id', $request->ids)->get();

        if ($recipients->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada tamu yang dipilih.'], 400);
        }

        $activeEvent = Event::currentAdminEvent() ?? Event::defaultPublicEvent();
        $eventTitle = $activeEvent?->title ?? Setting::get('event_title', 'The Executive Roundtable');
        $eventDate = $activeEvent?->date ?? Setting::get('event_date', '-');
        $eventTime = $activeEvent?->time ?? Setting::get('event_time', '-');
        $eventVenue = $activeEvent?->venue_name ?? Setting::get('event_venue_name', '-');
        $eventDresscode = $activeEvent?->dresscode ?? Setting::get('event_dresscode', '-');
        $linkForm = $activeEvent ? route('events.show', $activeEvent->slug) : route('home');

        $flyerPath = $this->resolveActiveEventFlyer();
        $flyerUrl = !empty($flyerPath) ? asset($flyerPath) : $linkForm;
        $deadlineEnabled = Setting::get('registration_deadline_enabled', '0') === '1';
        $batasWaktu = $deadlineEnabled ? Setting::get('registration_deadline_text', '-') : 'Sesuai kuota tersedia';

        $template = $request->filled('custom_message')
            ? $request->custom_message
            : Setting::get('wa_invitation_template', "Yth. Bapak/Ibu {nama},\n\nKami mengundang Anda untuk hadir pada acara {nama_acara} ({tanggal}, {waktu} di {venue}).\n\nSilakan daftar di: {link_form}");

        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';

        $sentCount = 0;
        $skippedNoEmail = 0;
        $failCount = 0;

        foreach ($recipients as $recipient) {
            $email = trim((string) ($recipient->email ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skippedNoEmail++;
                continue;
            }

            $body = str_replace([
                '{nama}', '{nama_acara}', '{tanggal}', '{waktu}', '{venue}', '{dresscode}', '{link_form}', '{batas_waktu}', '{link_flyer}',
            ], [
                $recipient->name, $eventTitle, $eventDate, $eventTime, $eventVenue, $eventDresscode, $linkForm, $batasWaktu, $flyerUrl,
            ], $template);

            $body = str_replace('*', '', $body);

            try {
                Mail::to($email)->send(new InvitationMail(
                    recipientName: $recipient->name,
                    renderedBody: $body,
                    registrationUrl: $linkForm,
                    event: $activeEvent,
                    flyerPath: $attachFlyer ? $flyerPath : null,
                ));

                if ($targetType === 'guest') {
                    $recipient->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                }
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim email undangan ke {$email}: " . $e->getMessage());
                $failCount++;
            }
        }

        return response()->json([
            'success' => $sentCount > 0,
            'sent_count' => $sentCount,
            'skipped_no_email' => $skippedNoEmail,
            'fail_count' => $failCount,
            'message' => "Pengiriman email selesai: {$sentCount} berhasil dikirim"
                . ($skippedNoEmail > 0 ? ", {$skippedNoEmail} dilewati (tidak ada email)" : '')
                . ($failCount > 0 ? ", {$failCount} gagal." : '.'),
        ]);
    }

    /**
     * Tampilkan halaman khusus pembuatan & pengiriman Tiket QR Presensi
     */
    public function ticketPage()
    {
        $savedTemplates = $this->getSavedMessageTemplates('ticket');
        $defaultTemplate = $savedTemplates[0]['content'];

        $template = Setting::get('wa_template', $defaultTemplate);
        $template = str_replace([
            'kegiatan KADIN 2026',
            'Panitia KADIN 2026',
            'Panitia KADIN Indonesia 2026',
            'KADIN Indonesia 2026',
            'KADIN 2026',
            'KADIN Indonesia',
            'kegiatan C LEVEL Indonesia 2026',
            'Panitia C LEVEL Indonesia 2026',
            'C LEVEL Indonesia 2026',
            'C LEVEL Indonesia',
        ], [
            'kegiatan Wonderful 2026',
            'Panitia Wonderful 2026',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful 2026',
            'Wonderful',
            'kegiatan Wonderful 2026',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful',
        ], $template);

        $activeEvent = Event::currentAdminEvent();
        $participants = Participant::where('approval_status', 'approved')
            ->when($activeEvent, fn ($q) => $q->where('event_id', $activeEvent->id))
            ->latest()
            ->get();

        // Sample peserta untuk live preview di samping kanan
        $sample = $participants->first() ?? new Participant([
            'name' => 'Bpk. Ir. Hendro Wibowo',
            'company' => 'Wonderful',
            'position' => 'Executive Director',
            'phone' => '081234567890',
            'qr_token' => 'CL26-EXMPL01',
        ]);

        $eventFlyer = $this->resolveActiveEventFlyer();
        $eventFlyerUrl = !empty($eventFlyer) ? asset($eventFlyer) : '';

        return view('admin.tickets', compact('template', 'savedTemplates', 'participants', 'sample', 'eventFlyer', 'eventFlyerUrl'));
    }

    /**
     * Kirim tiket presensi QR ke 1 peserta / nomor tujuan
     */
    public function sendSingleTicket(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'participant_id' => 'nullable|exists:participants,id',
            'custom_message' => 'nullable|string',
            'media_type' => 'nullable|string', // 'qr', 'flyer', 'none'
            'media_url' => 'nullable|string',
        ]);

        if ($request->filled('participant_id')) {
            $participant = Participant::findOrFail($request->participant_id);
        } else {
            $participant = Participant::first() ?? new Participant([
                'name' => 'Tamu Kehormatan',
                'company' => 'Wonderful',
                'position' => 'Peserta',
                'phone' => $request->phone,
                'qr_token' => 'KD26-' . strtoupper(\Illuminate\Support\Str::random(8)),
            ]);
        }

        $mediaUrlOverride = null;
        if ($request->input('media_type') === 'flyer' || $request->boolean('attach_flyer')) {
            $flyer = $this->resolveActiveEventFlyer();
            $mediaUrlOverride = $request->filled('media_url') ? $request->media_url : (!empty($flyer) ? asset($flyer) : null);
        } elseif ($request->input('media_type') === 'none') {
            $mediaUrlOverride = 'none';
        } elseif ($request->filled('media_url')) {
            $mediaUrlOverride = $request->media_url;
        }

        $result = TwilioService::sendTicket(
            participant: $participant,
            toPhoneOverride: $request->phone,
            customTemplate: $request->custom_message,
            mediaUrlOverride: $mediaUrlOverride
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Kirim tiket presensi QR massal (bulk blast) via Twilio ke peserta terpilih
     */
    public function sendBulkTicket(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:participants,id',
            'custom_message' => 'nullable|string',
            'media_type' => 'nullable|string',
            'media_url' => 'nullable|string',
        ]);

        $participants = Participant::whereIn('id', $request->ids)->get();

        if ($participants->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada peserta yang dipilih.',
            ], 400);
        }

        $mediaUrlOverride = null;
        if ($request->input('media_type') === 'flyer' || $request->boolean('attach_flyer')) {
            $flyer = $this->resolveActiveEventFlyer();
            $mediaUrlOverride = $request->filled('media_url') ? $request->media_url : (!empty($flyer) ? asset($flyer) : null);
        } elseif ($request->input('media_type') === 'none') {
            $mediaUrlOverride = 'none';
        } elseif ($request->filled('media_url')) {
            $mediaUrlOverride = $request->media_url;
        }

        $sentCount = 0;
        $failCount = 0;

        foreach ($participants as $participant) {
            $result = TwilioService::sendTicket(
                participant: $participant,
                customTemplate: $request->custom_message,
                mediaUrlOverride: $mediaUrlOverride
            );

            if ($result['success']) {
                $sentCount++;
            } else {
                $failCount++;
            }
        }

        return response()->json([
            'success' => $sentCount > 0,
            'sent_count' => $sentCount,
            'fail_count' => $failCount,
            'message' => "Blast tiket selesai: {$sentCount} tiket QR berhasil dikirim via Twilio." . ($failCount > 0 ? " ({$failCount} gagal)." : ""),
        ]);
    }

    /**
     * Tampilkan halaman khusus pembuatan & pengiriman Pengingat (Reminder H-1 / Hari-H)
     */
    public function reminderPage()
    {
        $savedTemplates = $this->getSavedMessageTemplates('reminder');
        $defaultReminderTemplate = $savedTemplates[0]['content'];

        $reminderTemplate = Setting::get('wa_reminder_template', $defaultReminderTemplate);
        $reminderTemplate = str_replace([
            'Panitia KADIN Indonesia 2026',
            'Panitia KADIN 2026',
            'KADIN Indonesia 2026',
            'KADIN 2026',
            'Menara Kadin Indonesia',
            'Kadin Indonesia',
            'KADIN Indonesia',
            'Panitia C LEVEL Indonesia 2026',
            'C LEVEL Indonesia 2026',
            'C LEVEL Indonesia',
            'Grand Ballroom C LEVEL Indonesia',
        ], [
            'Panitia Wonderful 2026',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful 2026',
            'SCBD Area',
            'Wonderful',
            'Wonderful',
            'Panitia Wonderful 2026',
            'Wonderful 2026',
            'Wonderful',
            'SCBD Area',
        ], $reminderTemplate);

        $contentSidReminder = Setting::get('twilio_reminder_template_id', '');
        $activeEvent = Event::currentAdminEvent();
        $participants = Participant::where('approval_status', 'approved')
            ->when($activeEvent, fn ($q) => $q->where('event_id', $activeEvent->id))
            ->latest()
            ->get();

        $eventFlyer = $this->resolveActiveEventFlyer();
        $eventFlyerUrl = !empty($eventFlyer) ? asset($eventFlyer) : '';

        $eventSettings = [
            'nama_acara' => $activeEvent?->title ?? Setting::get('event_title', 'The Executive Roundtable'),
            'tanggal' => $activeEvent?->date ?? Setting::get('event_date', '27 Oktober 2026'),
            'waktu' => $activeEvent?->time ?? Setting::get('event_time', '15.30 - 19.00 WIB'),
            'venue' => $activeEvent?->venue_name ?? Setting::get('event_venue_name', 'SCBD Area'),
            'dresscode' => $activeEvent?->dresscode ?? Setting::get('event_dresscode', 'By invitation only'),
            'link_flyer' => $eventFlyerUrl ?: ($activeEvent ? route('events.show', $activeEvent->slug) : route('home')),
        ];

        $sample = $participants->first() ?? new Participant([
            'name' => 'Bpk. Ir. Hendro Wibowo',
            'company' => 'Wonderful',
            'position' => 'Executive Director',
            'phone' => '081234567890',
            'qr_token' => 'CL26-EXMPL01',
        ]);

        $buttonTemplates = TwilioService::getButtonTemplates();

        return view('admin.reminder', compact(
            'reminderTemplate',
            'savedTemplates',
            'contentSidReminder',
            'participants',
            'eventSettings',
            'sample',
            'eventFlyer',
            'eventFlyerUrl',
            'buttonTemplates'
        ));
    }

    /**
     * Upload Attachment Reminder (Event Deck / Perubahan Rundown) via AJAX
     */
    public function uploadReminderAttachment(Request $request)
    {
        $request->validate([
            'attachment' => 'required|file|mimes:pdf,ppt,pptx,jpg,jpeg,png,webp|max:20480',
        ]);

        $file = $request->file('attachment');
        $filename = 'reminder_' . time() . '.' . $file->getClientOriginalExtension();
        $dest = public_path('uploads/attachments');
        if (!is_dir($dest)) {
            mkdir($dest, 0755, true);
        }
        $file->move($dest, $filename);

        return response()->json([
            'success' => true,
            'url' => asset('uploads/attachments/' . $filename),
            'filename' => $file->getClientOriginalName(),
            'message' => 'Lampiran berhasil diunggah.',
        ]);
    }

    /**
     * Simpan template & Content SID khusus reminder
     */
    public function saveReminderSettings(Request $request)
    {
        $request->validate([
            'wa_reminder_template' => 'required|string',
            'twilio_reminder_template_id' => 'nullable|string',
        ]);

        Setting::set('wa_reminder_template', $request->wa_reminder_template);
        Setting::set('twilio_reminder_template_id', $request->twilio_reminder_template_id ?? '');

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan template reminder berhasil disimpan!',
        ]);
    }

    /**
     * Kirim reminder ke 1 peserta / nomor tujuan
     */
    public function sendSingleReminder(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'participant_id' => 'nullable|exists:participants,id',
            'custom_message' => 'nullable|string',
            'content_sid' => 'nullable|string',
            'attach_flyer' => 'nullable',
            'media_url' => 'nullable|string',
        ]);

        if ($request->filled('participant_id')) {
            $participant = Participant::findOrFail($request->participant_id);
        } else {
            $participant = Participant::first() ?? new Participant([
                'name' => 'Tamu Kehormatan',
                'company' => 'Wonderful',
                'position' => 'Peserta',
                'phone' => $request->phone,
                'qr_token' => 'KD26-TEST001',
            ]);
        }

        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';
        $mediaUrl = null;
        if ($request->filled('media_url')) {
            $mediaUrl = $request->media_url;
        } elseif ($attachFlyer) {
            $flyer = $this->resolveActiveEventFlyer();
            $mediaUrl = !empty($flyer) ? asset($flyer) : null;
        }

        $result = TwilioService::sendReminder(
            participant: $participant,
            toPhoneOverride: $request->phone,
            customTemplate: $request->custom_message,
            contentSidOverride: $request->content_sid,
            mediaUrl: $mediaUrl
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Kirim reminder massal (bulk blast) via Twilio ke peserta terpilih
     */
    public function sendBulkReminder(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:participants,id',
            'custom_message' => 'nullable|string',
            'content_sid' => 'nullable|string',
            'attach_flyer' => 'nullable',
            'media_url' => 'nullable|string',
        ]);

        $participants = Participant::whereIn('id', $request->ids)->get();

        if ($participants->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada peserta yang dipilih.',
            ], 400);
        }

        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';
        $mediaUrl = null;
        if ($request->filled('media_url')) {
            $mediaUrl = $request->media_url;
        } elseif ($attachFlyer) {
            $flyer = $this->resolveActiveEventFlyer();
            $mediaUrl = !empty($flyer) ? asset($flyer) : null;
        }

        $sentCount = 0;
        $failCount = 0;

        foreach ($participants as $participant) {
            $result = TwilioService::sendReminder(
                participant: $participant,
                customTemplate: $request->custom_message,
                contentSidOverride: $request->content_sid,
                mediaUrl: $mediaUrl
            );

            if ($result['success']) {
                $sentCount++;
            } else {
                $failCount++;
            }
        }

        return response()->json([
            'success' => $sentCount > 0,
            'sent_count' => $sentCount,
            'fail_count' => $failCount,
            'message' => "Blast reminder selesai: {$sentCount} pesan berhasil dikirim via Twilio." . ($failCount > 0 ? " ({$failCount} gagal)." : ""),
        ]);
    }

    /**
     * Kirim Tiket QR massal via Email ke peserta terpilih
     */
    public function sendBulkTicketEmail(Request $request)
    {
        return $this->sendBulkParticipantEmail($request, 'ticket');
    }

    /**
     * Kirim Reminder massal via Email ke peserta terpilih
     */
    public function sendBulkReminderEmail(Request $request)
    {
        return $this->sendBulkParticipantEmail($request, 'reminder');
    }

    /**
     * Shared helper kirim email massal untuk QR Ticket & Reminder
     */
    private function sendBulkParticipantEmail(Request $request, string $type)
    {
        $request->validate([
            'ids' => 'required|array',
            'custom_message' => 'nullable|string',
            'attach_flyer' => 'nullable',
        ]);

        $participants = Participant::with('event')->whereIn('id', $request->ids)->get();
        if ($participants->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada peserta yang dipilih.'], 400);
        }

        $activeEvent = Event::currentAdminEvent() ?? Event::defaultPublicEvent();
        $flyerPath = $this->resolveActiveEventFlyer();
        $attachFlyer = $request->boolean('attach_flyer') || $request->attach_flyer === '1' || $request->attach_flyer === 1 || $request->attach_flyer === 'true';

        $template = $request->filled('custom_message')
            ? $request->custom_message
            : ($this->getSavedMessageTemplates($type)[0]['content'] ?? '');

        $sentCount = 0;
        $skippedNoEmail = 0;
        $failCount = 0;

        foreach ($participants as $participant) {
            $email = trim((string) ($participant->email ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skippedNoEmail++;
                continue;
            }

            $ev = $participant->event ?? $activeEvent;
            $eventFlyerUrl = !empty($ev?->flyer) ? asset($ev->flyer) : ($flyerPath ? asset($flyerPath) : route('home'));

            $body = str_replace([
                '{nama}', '{instansi}', '{jabatan}', '{kode_tiket}', '{link_tiket}',
                '{nama_acara}', '{tanggal}', '{waktu}', '{venue}', '{dresscode}',
                '{link_flyer}', '{link_konfirmasi_hadir}', '{link_konfirmasi_batal}',
            ], [
                $participant->name,
                $participant->company ?? '-',
                $participant->position ?? '-',
                $participant->qr_token,
                route('participants.card', $participant->qr_token),
                $ev?->title ?? 'Wonderful Event',
                $ev?->date ?? '-',
                $ev?->time ?? '-',
                $ev?->venue_name ?? '-',
                $ev?->dresscode ?? '-',
                $eventFlyerUrl,
                route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'yes']),
                route('participants.rsvp', ['token' => $participant->qr_token, 'status' => 'no']),
            ], $template);

            $body = str_replace('*', '', $body);

            try {
                Mail::to($email)->send(new EventMessageMail(
                    participant: $participant,
                    renderedBody: $body,
                    messageType: $type,
                    event: $ev,
                    flyerPath: $attachFlyer ? ($ev?->flyer ?: $flyerPath) : null,
                ));
                $sentCount++;
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim email {$type} ke {$email}: " . $e->getMessage());
                $failCount++;
            }
        }

        return response()->json([
            'success' => $sentCount > 0,
            'sent_count' => $sentCount,
            'skipped_no_email' => $skippedNoEmail,
            'fail_count' => $failCount,
            'message' => "Pengiriman email selesai: {$sentCount} berhasil dikirim"
                . ($skippedNoEmail > 0 ? ", {$skippedNoEmail} dilewati (tidak ada email)" : '')
                . ($failCount > 0 ? ", {$failCount} gagal." : '.'),
        ]);
    }

    /**
     * Webhook Handler untuk Pesan Balasan Masuk dari Twilio WhatsApp (Quick Reply / Text RSVP)
     */
    public function handleTwilioWebhook(Request $request)
    {
        $from = $request->input('From', ''); // whatsapp:+628xxx
        $body = trim(strtolower($request->input('Body', '')));
        $buttonPayload = trim(strtolower($request->input('ButtonPayload', '')));
        $buttonText = trim(strtolower($request->input('ButtonText', '')));

        // Bersihkan nomor pengirim
        $cleanPhone = preg_replace('/[^0-9]/', '', $from);
        if (str_starts_with($cleanPhone, '62')) {
            $shortPhone = '0' . substr($cleanPhone, 2);
        } else {
            $shortPhone = $cleanPhone;
        }

        // Cari peserta berdasarkan nomor telepon
        $participant = Participant::where('phone', $cleanPhone)
            ->orWhere('phone', $shortPhone)
            ->orWhere('phone', '+' . $cleanPhone)
            ->orWhere('phone', 'like', "%{$shortPhone}%")
            ->latest()
            ->first();

        $replyMessage = "";

        if ($participant) {
            $isNo = str_contains($body, 'batal') || str_contains($body, 'tidak') || str_contains($body, 'unable')
                || str_contains($body, 'decline') || str_contains($body, 'berhalangan') || $body === 'no'
                || str_contains($buttonPayload, 'no') || str_contains($buttonPayload, 'unable') || str_contains($buttonPayload, 'decline')
                || str_contains($buttonText, 'berhalangan') || str_contains($buttonText, 'unable') || str_contains($buttonText, 'tidak') || $buttonText === 'no';

            $isYes = !$isNo && (
                str_contains($body, 'hadir') || str_contains($body, 'attending') || str_contains($body, 'confirm')
                || str_contains($body, 'ya') || str_contains($body, 'yes')
                || str_contains($buttonPayload, 'yes') || str_contains($buttonPayload, 'attending') || str_contains($buttonPayload, 'confirm')
                || str_contains($buttonText, 'hadir') || str_contains($buttonText, 'attending') || str_contains($buttonText, 'ya') || $buttonText === 'yes'
            );

            if ($isYes) {
                $participant->update([
                    'rsvp_status' => 'confirmed_yes',
                    'rsvp_at' => now(),
                ]);
                $replyMessage = "Terima kasih Bapak/Ibu {$participant->name}, konfirmasi kehadiran Anda telah kami catat. Tiket presensi dapat diakses di: " . route('participants.card', $participant->qr_token);
            } elseif ($isNo) {
                $participant->update([
                    'rsvp_status' => 'confirmed_no',
                    'rsvp_at' => now(),
                ]);
                $replyMessage = "Terima kasih informasinya Bapak/Ibu {$participant->name}, kami telah mencatat bahwa Anda berhalangan hadir.";
            }
        }

        // Format TwiML XML Response
        $twiml = '<?xml version="1.0" encoding="UTF-8"?><Response>';
        if (!empty($replyMessage)) {
            $twiml .= '<Message>' . htmlspecialchars($replyMessage) . '</Message>';
        }
        $twiml .= '</Response>';

        return response($twiml, 200, ['Content-Type' => 'text/xml']);
    }
}
