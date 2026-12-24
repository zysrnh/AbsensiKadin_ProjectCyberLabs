<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class EventSettingController extends Controller
{
    /**
     * Pindah Event Aktif di Sidebar (termasuk mode 'all' untuk pantau keseluruhan)
     */
    public function switchEvent(Request $request)
    {
        $eventId = $request->input('event_id');

        if ($eventId === 'all') {
            session(['active_event_id' => 'all']);
        } else {
            $event = Event::findOrFail($eventId);
            session(['active_event_id' => $event->id]);
        }

        return redirect()->back()->with('success', $eventId === 'all'
            ? 'Menampilkan data gabungan dari seluruh event.'
            : 'Berhasil beralih ke event: ' . ($event->title ?? ''));
    }

    /**
     * Tampilkan halaman manajemen & pengaturan informasi acara (Multi-Event)
     */
    public function index(Request $request)
    {
        $events = Event::withCount(['participants', 'invitationGuests'])->orderBy('id')->get();

        if ($request->filled('event_id')) {
            $selected = Event::find($request->input('event_id'));
            if ($selected) {
                session(['active_event_id' => $selected->id]);
            }
        }

        $activeEvent = Event::currentAdminEvent() ?? $events->first();

        $settings = [
            'event_id' => $activeEvent?->id,
            'event_slug' => $activeEvent?->slug ?? 'event',
            'event_title' => $activeEvent?->title ?? 'The Executive Roundtable',
            'event_organizer' => $activeEvent?->organizer ?? 'Wonderful',
            'event_date' => $activeEvent?->date ?? '',
            'event_time' => $activeEvent?->time ?? '',
            'event_venue_name' => $activeEvent?->venue_name ?? '',
            'event_venue_address' => $activeEvent?->venue_address ?? '',
            'event_maps_url' => $activeEvent?->maps_url ?? '',
            'event_maps_iframe' => $activeEvent?->maps_iframe ?? '',
            'event_dresscode' => $activeEvent?->dresscode ?? '',
            'event_description' => $activeEvent?->description ?? '',
            'event_flyer' => $activeEvent?->flyer ?? '',
            'event_flyer_fit' => $activeEvent?->flyer_fit ?? 'contain',
            'event_deck_path' => $activeEvent?->event_deck_path ?? '',
            'display_welcome_text' => $activeEvent?->display_welcome_text ?? 'Selamat Datang di',
            'display_event_title' => $activeEvent?->display_event_title ?? 'Wonderful 2026',
            'display_instruction_text' => $activeEvent?->display_instruction_text ?? 'Silakan arahkan tiket QR Anda pada meja registrasi.',
            'registration_quota' => $activeEvent?->registration_quota,
            'is_active' => $activeEvent?->is_active ?? true,
        ];

        return view('admin.event-settings', compact('settings', 'events', 'activeEvent'));
    }

    /**
     * Buat Event Baru (Multi-Event)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'organizer' => 'nullable|string|max:255',
            'date' => 'required|string|max:100',
            'time' => 'required|string|max:100',
            'venue_name' => 'required|string|max:255',
            'venue_address' => 'required|string|max:500',
            'dresscode' => 'nullable|string|max:255',
            'registration_quota' => 'nullable|integer|min:1',
        ]);

        $slug = Event::generateUniqueSlug($validated['title']);

        $event = Event::create([
            'slug' => $slug,
            'title' => $validated['title'],
            'organizer' => !empty($validated['organizer']) ? $validated['organizer'] : 'Wonderful',
            'date' => $validated['date'],
            'time' => $validated['time'],
            'venue_name' => $validated['venue_name'],
            'venue_address' => $validated['venue_address'],
            'dresscode' => !empty($validated['dresscode']) ? $validated['dresscode'] : 'Business Formal / Batik',
            'description' => $validated['title'],
            'display_welcome_text' => 'Selamat Datang di',
            'display_event_title' => $validated['title'],
            'display_instruction_text' => 'Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time.',
            'registration_quota' => $validated['registration_quota'] ?? null,
            'is_active' => true,
        ]);

        session(['active_event_id' => $event->id]);

        return redirect()->route('admin.event-settings', ['event_id' => $event->id])
            ->with('success', "Event baru \"{$event->title}\" berhasil dibuat dengan link unik /event/{$event->slug}!");
    }

    /**
     * Simpan pembaruan pengaturan acara untuk Event yang sedang aktif
     */
    public function update(Request $request)
    {
        $event = $request->filled('event_id')
            ? Event::findOrFail($request->input('event_id'))
            : (Event::currentAdminEvent() ?? Event::firstOrFail());

        $validated = $request->validate([
            'event_title' => 'required|string|max:255',
            'event_slug' => 'nullable|string|max:120|alpha_dash',
            'event_organizer' => 'nullable|string|max:255',
            'event_date' => 'required|string|max:100',
            'event_time' => 'required|string|max:100',
            'event_venue_name' => 'required|string|max:255',
            'event_venue_address' => 'required|string|max:500',
            'event_maps_url' => 'nullable|string|max:500',
            'event_maps_iframe' => 'nullable|string',
            'event_dresscode' => 'required|string|max:255',
            'event_description' => 'nullable|string|max:2000',
            'flyer_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|max:10240',
            'event_deck_file' => 'nullable|file|mimes:pdf,ppt,pptx|max:20480',
            'event_flyer_fit' => 'nullable|string|in:contain,cover',
            'display_welcome_text' => 'nullable|string|max:255',
            'display_event_title' => 'nullable|string|max:255',
            'display_instruction_text' => 'nullable|string|max:1000',
            'registration_quota' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
        ]);

        $flyerPath = $event->flyer;
        if ($request->input('remove_flyer') == '1') {
            $flyerPath = '';
        }

        if ($request->hasFile('flyer_file')) {
            $file = $request->file('flyer_file');
            $filename = 'flyer_' . $event->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/flyers');

            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);
            $flyerPath = 'uploads/flyers/' . $filename;
        }

        $deckPath = $event->event_deck_path;
        if ($request->input('remove_event_deck') == '1') {
            $deckPath = null;
        }
        if ($request->hasFile('event_deck_file')) {
            $deckFile = $request->file('event_deck_file');
            $deckName = 'deck_' . $event->id . '_' . time() . '.' . $deckFile->getClientOriginalExtension();
            $deckDir = public_path('uploads/decks');
            if (!File::exists($deckDir)) {
                File::makeDirectory($deckDir, 0755, true);
            }
            $deckFile->move($deckDir, $deckName);
            $deckPath = 'uploads/decks/' . $deckName;
        }

        $slugInput = trim((string) ($validated['event_slug'] ?? ''));
        $slug = $slugInput !== ''
            ? Event::generateUniqueSlug($slugInput, $event->id)
            : $event->slug;

        $event->update([
            'slug' => $slug,
            'title' => $validated['event_title'],
            'organizer' => $validated['event_organizer'] ?? 'Wonderful',
            'date' => $validated['event_date'],
            'time' => $validated['event_time'],
            'venue_name' => $validated['event_venue_name'],
            'venue_address' => $validated['event_venue_address'],
            'maps_url' => $validated['event_maps_url'] ?? null,
            'maps_iframe' => $validated['event_maps_iframe'] ?? null,
            'dresscode' => $validated['event_dresscode'],
            'description' => $validated['event_description'] ?? null,
            'flyer' => $flyerPath,
            'flyer_fit' => $request->input('event_flyer_fit', 'contain'),
            'event_deck_path' => $deckPath,
            'display_welcome_text' => $validated['display_welcome_text'] ?? 'Selamat Datang di',
            'display_event_title' => $validated['display_event_title'] ?? $validated['event_title'],
            'display_instruction_text' => $validated['display_instruction_text'] ?? 'Silakan arahkan tiket QR Anda pada meja registrasi.',
            'registration_quota' => $validated['registration_quota'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        session(['active_event_id' => $event->id]);

        return redirect()->route('admin.event-settings', ['event_id' => $event->id])
            ->with('success', "Pengaturan event \"{$event->title}\" berhasil diperbarui!");
    }

    /**
     * Hapus Event (minimal harus tersisa 1 event)
     */
    public function destroy(Event $event)
    {
        if (Event::count() <= 1) {
            return redirect()->back()->with('error', 'Minimal harus ada 1 event di sistem.');
        }

        $title = $event->title;
        $event->delete();

        $next = Event::orderBy('id')->first();
        session(['active_event_id' => $next?->id]);

        return redirect()->route('admin.event-settings')
            ->with('success', "Event \"{$title}\" berhasil dihapus.");
    }
}
