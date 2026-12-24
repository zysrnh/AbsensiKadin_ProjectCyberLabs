<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Participant;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ParticipantController extends Controller
{
    /**
     * Resolve event dari slug atau fallback ke event default aktif
     */
    private function resolvePublicEvent(?string $slug = null): ?Event
    {
        if ($slug) {
            return Event::where('slug', $slug)->firstOrFail();
        }

        return Event::defaultPublicEvent();
    }

    /**
     * Tampilkan landing page informasi acara di route / atau /event/{slug}
     */
    public function event(Request $request, ?string $slug = null)
    {
        $event = $this->resolvePublicEvent($slug);
        $showEnvelope = !$request->has('direct');
        $settings = $this->getEventSettings($event);
        $isExpired = $event ? $event->isRegistrationClosed() : $this->checkIsExpired($settings);

        return view('participants.event', compact('settings', 'isExpired', 'showEnvelope', 'event'));
    }

    /**
     * Tampilkan form registrasi / pendaftaran di route /register atau /event/{slug}/register
     */
    public function create(Request $request, ?string $slug = null)
    {
        $event = $this->resolvePublicEvent($slug);
        $showEnvelope = false;
        $settings = $this->getEventSettings($event);
        $isExpired = $event ? $event->isRegistrationClosed() : $this->checkIsExpired($settings);

        return view('participants.create', compact('settings', 'isExpired', 'showEnvelope', 'event'));
    }

    /**
     * Helper load konfigurasi acara dari Event model (dengan fallback ke Setting lama)
     */
    private function getEventSettings(?Event $event = null): array
    {
        if ($event) {
            return [
                'event_title' => $event->title,
                'event_organizer' => $event->organizer ?: 'Wonderful',
                'event_date' => $event->date ?: '',
                'event_time' => $event->time ?: '',
                'event_venue_name' => $event->venue_name ?: '',
                'event_venue_address' => $event->venue_address ?: '',
                'event_maps_url' => $event->maps_url ?: 'https://maps.google.com/?q=Jakarta',
                'event_maps_iframe' => $event->maps_iframe ?: '',
                'event_dresscode' => $event->dresscode ?: 'By invitation only',
                'event_description' => $event->description ?: '',
                'event_flyer' => $event->flyer ?: '',
                'event_flyer_fit' => $event->flyer_fit ?: 'contain',
                'registration_deadline_enabled' => (bool) $event->registration_deadline_enabled,
                'registration_deadline' => $event->registration_deadline ?: '',
                'registration_deadline_text' => $event->registration_deadline_text ?: '',
                'registration_quota' => $event->registration_quota,
            ];
        }

        return [
            'event_title' => Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact'),
            'event_organizer' => Setting::get('event_organizer', 'Wonderful'),
            'event_date' => Setting::get('event_date', '27 Oktober 2026'),
            'event_time' => Setting::get('event_time', '15:30 - 19:00 WIB'),
            'event_venue_name' => Setting::get('event_venue_name', 'SCBD Area'),
            'event_venue_address' => Setting::get('event_venue_address', 'SCBD Area, Jakarta'),
            'event_maps_url' => Setting::get('event_maps_url', 'https://maps.google.com/?q=Jakarta'),
            'event_maps_iframe' => Setting::get('event_maps_iframe', ''),
            'event_dresscode' => Setting::get('event_dresscode', 'Batik Formal / Pakaian Bisnis Rapi'),
            'event_description' => Setting::get('event_description', 'Pertemuan strategis para pelaku usaha, pimpinan asosiasi, dan pemangku kepentingan industri nasional dalam rangka akselerasi ekonomi dan kolaborasi bisnis berkelanjutan.'),
            'event_flyer' => Setting::get('event_flyer', ''),
            'event_flyer_fit' => Setting::get('event_flyer_fit', 'contain'),
            'registration_deadline_enabled' => Setting::get('registration_deadline_enabled', '0') === '1',
            'registration_deadline' => Setting::get('registration_deadline', '2026-10-27T23:59'),
            'registration_deadline_text' => Setting::get('registration_deadline_text', '27 Oktober 2026, 23:59 WIB'),
        ];
    }

    /**
     * Helper cek kadaluarsa batas waktu pendaftaran
     */
    private function checkIsExpired(array $settings): bool
    {
        if ($settings['registration_deadline_enabled'] && !empty($settings['registration_deadline'])) {
            try {
                return now()->greaterThan(\Carbon\Carbon::parse($settings['registration_deadline']));
            } catch (\Throwable $e) {
                return false;
            }
        }
        return false;
    }

    /**
     * Simpan data registrasi dan generate QR Token unik
     */
    public function store(Request $request, ?string $slug = null)
    {
        $event = $this->resolvePublicEvent($slug);

        // Proteksi jika pendaftaran sudah ditutup (kuota penuh / melewati batas waktu)
        if ($event && $event->isRegistrationClosed()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Mohon maaf, pendaftaran untuk acara ini sudah ditutup (kuota penuh atau melewati batas waktu).');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:25',
            'email' => 'required|email|max:255',
            'position' => 'required|string|max:255',
            'company' => 'required|string|max:255',
            'industry' => 'required|string|max:255',
            'sub_industry' => 'required|string|max:255',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'position.required' => 'Jabatan wajib diisi.',
            'company.required' => 'Company wajib diisi.',
            'industry.required' => 'Industri wajib diisi.',
            'sub_industry.required' => 'Sub-Industri wajib diisi.',
        ]);

        // Generate Token QR unik: KD26-XXXXXXXX
        do {
            $token = 'KD26-' . strtoupper(Str::random(8));
        } while (Participant::where('qr_token', $token)->exists());

        $participant = Participant::create([
            'event_id' => $event?->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'position' => $validated['position'],
            'company' => $validated['company'],
            'industry' => $validated['industry'],
            'sub_industry' => $validated['sub_industry'],
            'notes' => null,
            'qr_token' => $token,
            'status' => 'registered',
        ]);

        return redirect()->route('participants.requested', $participant->qr_token)
            ->with('success', 'Permintaan bergabung berhasil diajukan!');
    }

    /**
     * Tampilkan halaman konfirmasi pengajuan / Request to Join
     */
    public function requested(string $token)
    {
        $participant = Participant::where('qr_token', $token)->firstOrFail();
        $eventTitle = Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact');

        return view('participants.requested', compact('participant', 'eventTitle'));
    }

    /**
     * Tampilkan halaman kartu QR peserta
     */
    public function card(string $token)
    {
        $participant = Participant::where('qr_token', $token)->firstOrFail();
        $eventSettings = [
            'title' => Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact'),
            'date' => Setting::get('event_date', '27 Oktober 2026'),
            'time' => Setting::get('event_time', '15:30 - 19:00 WIB'),
            'venue' => Setting::get('event_venue_name', 'SCBD Area'),
            'dresscode' => Setting::get('event_dresscode', 'By invitation only'),
        ];

        return view('participants.card', compact('participant', 'eventSettings'));
    }

    /**
     * Tampilkan daftar peserta untuk admin/panitia & fitur blast WA
     */
    public function index(Request $request)
    {
        $query = Participant::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('qr_token', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $participants = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'total' => Participant::count(),
            'attended' => Participant::where('status', 'attended')->count(),
            'registered' => Participant::where('status', 'registered')->count(),
        ];

        return view('participants.index', compact('participants', 'stats'));
    }

    /**
     * Tampilkan halaman scanner kamera untuk panitia/admin absensi
     */
    public function scan()
    {
        $recentAttended = Participant::where('status', 'attended')
            ->orderByDesc('attended_at')
            ->limit(10)
            ->get();

        return view('participants.scan', compact('recentAttended'));
    }

    /**
     * Endpoint API Daftar Event Aktif untuk Mobile Scanner
     */
    public function apiEvents()
    {
        $events = Event::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'slug', 'title', 'date', 'venue_name']);

        return response()->json([
            'success' => true,
            'events' => $events,
        ]);
    }

    /**
     * Endpoint API Verifikasi QR Code saat di-scan
     */
    public function verifyScan(Request $request)
    {
        $request->validate([
            'qr_token' => 'required|string',
            'event_id' => 'nullable|integer|exists:events,id',
        ]);

        $rawToken = trim($request->qr_token);
        
        // Ekstraksi jika yang di-scan berupa URL lengkap (misal: http://.../ticket/KD26-XXX)
        $token = $rawToken;
        if (str_contains($rawToken, '/')) {
            $parts = explode('/', rtrim($rawToken, '/'));
            $token = end($parts);
        }
        $token = strtoupper(trim($token));

        $participant = Participant::with('event')
            ->where(function ($q) use ($token, $rawToken) {
                $q->where('qr_token', $token)->orWhere('qr_token', $rawToken);
            })
            ->first();

        if (!$participant) {
            return response()->json([
                'success' => false,
                'message' => "QR Code ({$token}) tidak terdaftar dalam sistem Wonderful 2026.",
            ], 404);
        }

        if ($request->filled('event_id') && (int) $participant->event_id !== (int) $request->input('event_id')) {
            return response()->json([
                'success' => false,
                'message' => "Tiket {$participant->name} terdaftar untuk event lain (" . ($participant->event?->title ?? '-') . ").",
            ], 422);
        }

        if (($participant->approval_status ?? 'pending') !== 'approved') {
            $statusMsg = $participant->approval_status === 'rejected'
                ? 'pendaftaran peserta ini berstatus Ditolak (Rejected).'
                : 'pendaftaran peserta ini masih Menunggu Persetujuan (Pending).';
            return response()->json([
                'success' => false,
                'message' => "Check-in ditolak: {$statusMsg}",
                'participant' => $participant,
            ], 403);
        }

        if ($participant->status === 'attended') {
            $waktuFormatted = $participant->attended_at 
                ? $participant->attended_at->timezone('Asia/Jakarta')->translatedFormat('H:i:s, d M Y') . ' WIB'
                : '-';
            return response()->json([
                'success' => false,
                'already_attended' => true,
                'message' => "Peserta atas nama <b>{$participant->name}</b> sudah melakukan absensi pada {$waktuFormatted}",
                'participant' => $participant,
            ], 409);
        }

        // Catat kehadiran
        $participant->update([
            'status' => 'attended',
            'attended_at' => now(),
        ]);

        $waktuSekarang = $participant->attended_at 
            ? $participant->attended_at->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB'
            : now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB';

        return response()->json([
            'success' => true,
            'message' => "Absensi berhasil dicatat! Selamat datang, <b>{$participant->name}</b>.",
            'participant' => [
                'name' => $participant->name,
                'company' => $participant->company ?? '-',
                'position' => $participant->position ?? '-',
                'industry' => $participant->industry ?? '-',
                'event_title' => $participant->event?->title ?? 'Wonderful Event',
                'time' => $waktuSekarang,
                'qr_token' => $participant->qr_token,
            ],
        ]);
    }

    /**
     * Hapus peserta
     */
    public function destroy(Participant $participant)
    {
        $participant->delete();

        return redirect()->back()->with('success', 'Data peserta berhasil dihapus.');
    }

    /**
     * Endpoint raw image PNG QR Code untuk media Twilio WhatsApp
     */
    public function qrImage(string $token)
    {
        $participant = Participant::where('qr_token', $token)->firstOrFail();
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=500x500&margin=30&ecc=H&data=" . urlencode($participant->qr_token);

        try {
            $imageContent = \Illuminate\Support\Facades\Http::timeout(5)->get($qrUrl)->body();
            return response($imageContent, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        } catch (\Throwable $e) {
            return redirect($qrUrl);
        }
    }

    /**
     * Konfirmasi respon RSVP kehadiran via link 1-klik
     */
    public function rsvp(string $token, string $status)
    {
        $participant = Participant::where('qr_token', $token)->firstOrFail();

        $isAttending = in_array(strtolower($status), ['yes', 'hadir', 'y', '1', 'confirm']);
        $newRsvpStatus = $isAttending ? 'confirmed_yes' : 'confirmed_no';

        $participant->update([
            'rsvp_status' => $newRsvpStatus,
            'rsvp_at' => now(),
        ]);

        $settings = [
            'event_title' => Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact'),
            'event_organizer' => Setting::get('event_organizer', 'Wonderful'),
            'event_date' => Setting::get('event_date', '27 Oktober 2026'),
            'event_time' => Setting::get('event_time', '15.30 - 19.00 WIB'),
            'event_venue_name' => Setting::get('event_venue_name', 'SCBD Area'),
            'event_dresscode' => Setting::get('event_dresscode', 'By invitation only. Kindly confirm your attendance with the GWI team'),
        ];

        return view('participants.rsvp', compact('participant', 'isAttending', 'settings'));
    }
}



