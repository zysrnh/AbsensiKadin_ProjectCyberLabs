<?php

namespace App\Http\Controllers;

use App\Mail\ParticipantStatusMail;
use App\Models\Event;
use App\Models\Participant;
use App\Models\Setting;
use App\Services\ExcelExportService;
use App\Services\ExcelImportService;
use App\Services\TwilioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Halaman Dashboard Admin Pendaftar & Presensi
     */
    public function index(Request $request)
    {
        $activeEvent = Event::currentAdminEvent();
        $isAllEvents = Event::isAllEventsMode();

        $query = Participant::with('event');
        if ($activeEvent) {
            $query->where('event_id', $activeEvent->id);
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('industry', 'like', "%{$search}%")
                  ->orWhere('sub_industry', 'like', "%{$search}%")
                  ->orWhere('qr_token', 'like', "%{$search}%");
            });
        }

        // Filter Status Kehadiran
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter Status Seleksi (Approval)
        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        // Filter Industri
        if ($request->filled('industry')) {
            $query->where('industry', $request->industry);
        }

        // Filter Status RSVP
        if ($request->input('date') === 'today') {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('rsvp')) {
            if ($request->rsvp === 'pending') {
                $query->where(function ($q) {
                    $q->whereNull('rsvp_status')->orWhere('rsvp_status', 'pending');
                });
            } else {
                $query->where('rsvp_status', $request->rsvp);
            }
        }

        // Filter Tanggal
        if ($request->filled('date') && $request->date === 'today') {
            $query->whereDate('created_at', today());
        }

        $participants = $query->latest()->paginate(15)->withQueryString();

        // Kalkulasi Statistik Admin (terisolasi per Event Aktif, atau gabungan jika mode 'all')
        $baseStatsQuery = Participant::query()
            ->when($activeEvent, fn ($q) => $q->where('event_id', $activeEvent->id));

        $total = (clone $baseStatsQuery)->count();
        $attended = (clone $baseStatsQuery)->where('status', 'attended')->count();
        $registered = (clone $baseStatsQuery)->where('status', 'registered')->count();
        $todayRegistered = (clone $baseStatsQuery)->whereDate('created_at', today())->count();
        $rate = $total > 0 ? round(($attended / $total) * 100, 1) : 0;

        $rsvpAttending = (clone $baseStatsQuery)->where('rsvp_status', 'attending')->count();
        $rsvpDeclined = (clone $baseStatsQuery)->where('rsvp_status', 'declined')->count();
        $rsvpPending = (clone $baseStatsQuery)->where(function ($q) {
            $q->whereNull('rsvp_status')->orWhere('rsvp_status', 'pending');
        })->count();

        $pendingApproval = (clone $baseStatsQuery)->where('approval_status', 'pending')->count();
        $approvedCount = (clone $baseStatsQuery)->where('approval_status', 'approved')->count();
        $rejectedCount = (clone $baseStatsQuery)->where('approval_status', 'rejected')->count();

        $stats = [
            'total' => $total,
            'attended' => $attended,
            'registered' => $registered,
            'today_registered' => $todayRegistered,
            'attendance_rate' => $rate,
            'rsvp_attending' => $rsvpAttending,
            'rsvp_declined' => $rsvpDeclined,
            'rsvp_pending' => $rsvpPending,
            'pending_approval' => $pendingApproval,
            'approved' => $approvedCount,
            'rejected' => $rejectedCount,
        ];

        // 5 Absensi Terkini
        $recentCheckins = (clone $baseStatsQuery)
            ->where('status', 'attended')
            ->orderByDesc('attended_at')
            ->limit(5)
            ->get();

        // Daftar unik industri untuk filter dropdown
        $industries = (clone $baseStatsQuery)
            ->whereNotNull('industry')
            ->where('industry', '!=', '')
            ->distinct()
            ->orderBy('industry')
            ->pluck('industry');

        return view('admin.dashboard', compact('participants', 'stats', 'recentCheckins', 'industries', 'activeEvent', 'isAllEvents'));
    }

    /**
     * Check-in manual oleh admin langsung dari tabel dashboard
     */
    public function toggleCheckin(Participant $participant)
    {
        if ($participant->status === 'attended') {
            $participant->update([
                'status' => 'registered',
                'attended_at' => null,
            ]);
            $msg = "Status presensi {$participant->name} dikembalikan ke Belum Hadir.";
        } else {
            $participant->update([
                'status' => 'attended',
                'attended_at' => now(),
            ]);
            $msg = "Presensi {$participant->name} berhasil diverifikasi manual!";
        }

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $participant->status,
                'attended_at' => $participant->attended_at ? $participant->attended_at->isoFormat('dddd, D MMMM Y • HH:mm') . ' WIB' : null,
                'updated_at_formatted' => now()->isoFormat('dddd, D MMMM Y • HH:mm') . ' WIB',
                'message' => $msg,
                'participant_name' => $participant->name,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Setujui (Approve) peserta + kirim konfirmasi & Event Deck via Email/WA
     */
    public function approveParticipant(Participant $participant)
    {
        $participant->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        $this->dispatchApprovalNotification($participant->fresh('event'), 'approved');

        return response()->json([
            'success' => true,
            'message' => "{$participant->name} telah disetujui (Approved) dan notifikasi dikirim.",
        ]);
    }

    /**
     * Tolak (Reject) peserta + kirim pemberitahuan penolakan via Email/WA
     */
    public function rejectParticipant(Request $request, Participant $participant)
    {
        $reason = trim((string) $request->input('reason', ''));

        $participant->update([
            'approval_status' => 'rejected',
            'approved_at' => null,
            'rejection_reason' => $reason !== '' ? $reason : null,
        ]);

        $this->dispatchApprovalNotification($participant->fresh('event'), 'rejected', $reason);

        return response()->json([
            'success' => true,
            'message' => "Pendaftaran {$participant->name} telah ditolak dan pemberitahuan dikirim.",
        ]);
    }

    /**
     * Setujui banyak peserta terpilih sekaligus (Bulk Approve)
     */
    public function bulkApprove(Request $request)
    {
        $ids = array_filter((array) $request->input('ids', []));
        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada peserta yang dipilih.'], 422);
        }

        $participants = Participant::with('event')->whereIn('id', $ids)->get();
        foreach ($participants as $p) {
            $p->update([
                'approval_status' => 'approved',
                'approved_at' => now(),
                'rejection_reason' => null,
            ]);
            $this->dispatchApprovalNotification($p, 'approved');
        }

        return response()->json([
            'success' => true,
            'message' => $participants->count() . ' peserta berhasil disetujui (Approved).',
        ]);
    }

    /**
     * Helper kirim notifikasi Approval/Rejection via Email & WhatsApp
     */
    private function dispatchApprovalNotification(Participant $participant, string $statusType, ?string $reason = null): void
    {
        if (!empty($participant->email)) {
            try {
                Mail::to($participant->email)->send(new ParticipantStatusMail($participant, $participant->event, $statusType, $reason));
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim email {$statusType} ke {$participant->email}: " . $e->getMessage());
            }
        }

        if (!empty($participant->phone) && $participant->phone !== '-') {
            try {
                TwilioService::sendApprovalStatusMessage($participant, $statusType, $reason);
            } catch (\Throwable $e) {
                Log::warning("Gagal kirim WA {$statusType} ke {$participant->phone}: " . $e->getMessage());
            }
        }
    }

    /**
     * Hapus data pendaftar dari dashboard
     */
    public function destroy(Participant $participant)
    {
        $name = $participant->name;
        $participant->delete();

        return redirect()->back()->with('success', "Data peserta \"{$name}\" berhasil dihapus.");
    }

    /**
     * Hapus data pendaftar terpilih (bulk delete) dari dashboard
     */
    public function bulkDestroy(Request $request)
    {
        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_filter((array) $ids);

        if (empty($ids)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Tidak ada peserta yang dipilih untuk dihapus.'], 422);
            }
            return redirect()->back()->with('error', 'Tidak ada data peserta yang dipilih untuk dihapus.');
        }

        $count = Participant::whereIn('id', $ids)->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$count} data peserta berhasil dihapus."
            ]);
        }

        return redirect()->back()->with('success', "{$count} data peserta berhasil dihapus.");
    }

    /**
     * Helper ambil konfigurasi acara & layout ID Card per event
     */
    private function resolveIdCardContext(?Event $event): array
    {
        $rawTitle = $event?->title ?? Setting::get('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact');
        $rawVenue = $event?->venue_name ?? Setting::get('event_venue_name', 'SCBD Area');

        $cleanTitle = str_ireplace(['KADIN Indonesia', 'KADIN', 'C LEVEL Indonesia', 'C LEVEL'], 'Wonderful', $rawTitle);
        $cleanVenue = str_ireplace(['Menara Kadin Indonesia', 'Menara Kadin', 'Grand Ballroom C LEVEL Indonesia'], 'SCBD Area', $rawVenue);

        $eventSettings = [
            'nama_acara' => $cleanTitle,
            'tanggal' => $event?->date ?? Setting::get('event_date', '27 Oktober 2026'),
            'venue' => $cleanVenue,
        ];

        $globalConfig = json_decode(Setting::get('id_card_config', '{}'), true) ?: [];
        $idCardConfig = ($event && !empty($event->id_card_settings))
            ? $event->id_card_settings
            : $globalConfig;

        return [$eventSettings, $idCardConfig];
    }

    /**
     * Cetak ID Card Lanyard / Name Tag satuan untuk 1 peserta
     */
    public function printIdCard(Participant $participant)
    {
        $participants = collect([$participant]);
        $targetEvent = $participant->event ?? Event::currentAdminEvent();
        [$eventSettings, $idCardConfig] = $this->resolveIdCardContext($targetEvent);

        return view('admin.id-card', compact('participants', 'eventSettings', 'idCardConfig'));
    }

    /**
     * Cetak ID Card Lanyard / Name Tag massal untuk semua / hasil filter peserta
     */
    public function printBulkIdCards(Request $request)
    {
        $activeEvent = Event::currentAdminEvent();
        $query = Participant::query();
        if ($activeEvent) {
            $query->where('event_id', $activeEvent->id);
        }

        if ($request->filled('ids')) {
            $ids = is_array($request->ids) ? $request->ids : explode(',', $request->ids);
            $query->whereIn('id', $ids);
        } else {
            if ($request->filled('search')) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('company', 'like', "%{$search}%")
                      ->orWhere('position', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('industry', 'like', "%{$search}%")
                      ->orWhere('qr_token', 'like', "%{$search}%");
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('approval_status')) {
                $query->where('approval_status', $request->approval_status);
            }

            if ($request->filled('industry')) {
                $query->where('industry', $request->industry);
            }

            if ($request->input('date') === 'today') {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('rsvp')) {
                if ($request->rsvp === 'pending') {
                    $query->where(function ($q) {
                        $q->whereNull('rsvp_status')->orWhere('rsvp_status', 'pending');
                    });
                } else {
                    $query->where('rsvp_status', $request->rsvp);
                }
            }
        }

        $participants = $query->latest()->get();
        [$eventSettings, $idCardConfig] = $this->resolveIdCardContext($activeEvent);

        return view('admin.id-card', compact('participants', 'eventSettings', 'idCardConfig'));
    }

    /**
     * Simpan kustomisasi format ID Card Lanyard (per Event aktif)
     */
    public function saveIdCardSettings(Request $request)
    {
        $activeEvent = Event::currentAdminEvent();
        $existing = ($activeEvent && !empty($activeEvent->id_card_settings))
            ? $activeEvent->id_card_settings
            : (json_decode(Setting::get('id_card_config', '{}'), true) ?: []);

        $data = $request->except(['_token', 'background_image_file']);

        // Handle upload gambar background custom jika ada
        if ($request->hasFile('background_image_file')) {
            $file = $request->file('background_image_file');
            $filename = 'id_card_bg_' . ($activeEvent?->id ?? 'global') . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/id_card');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);
            $data['background_image'] = asset('uploads/id_card/' . $filename);
        }

        $merged = array_merge($existing, $data);
        if ($activeEvent) {
            $activeEvent->update(['id_card_settings' => $merged]);
        } else {
            Setting::set('id_card_config', json_encode($merged));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Pengaturan ID Card berhasil disimpan' . ($activeEvent ? " untuk event {$activeEvent->title}!" : '!'),
                'config' => $merged,
            ]);
        }

        return back()->with('success', 'Pengaturan ID Card berhasil disimpan!');
    }

    /**
     * Reset kustomisasi format ID Card ke default bawaan (per Event aktif)
     */
    public function resetIdCardSettings(Request $request)
    {
        $activeEvent = Event::currentAdminEvent();
        if ($activeEvent) {
            $activeEvent->update(['id_card_settings' => null]);
        } else {
            Setting::set('id_card_config', null);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Format ID Card berhasil di-reset ke default.',
            ]);
        }

        return back()->with('success', 'Format ID Card berhasil di-reset ke default.');
    }

    /**
     * Export data pendaftar ke file CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $fileName = 'pendaftar_clevel_2026_' . date('Y-m-d_His') . '.csv';
        
        $query = Participant::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('qr_token', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->input('date') === 'today') {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('rsvp')) {
            $query->where('rsvp_status', $request->input('rsvp'));
        }

        $participants = $query->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($participants) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header kolom
            fputcsv($handle, [
                'No',
                'Kode Tiket QR',
                'Nama Lengkap',
                'Instansi / Perusahaan',
                'Jabatan',
                'Industri',
                'Sub-Industri',
                'Nomor WhatsApp',
                'Email',
                'Status Presensi',
                'Status RSVP',
                'Waktu Hadir',
                'Waktu RSVP',
                'Waktu Pendaftaran',
            ], ';');

            foreach ($participants as $index => $p) {
                $rsvpLabel = match($p->rsvp_status) {
                    'attending' => 'KONFIRMASI HADIR',
                    'declined' => 'BERHALANGAN',
                    default => 'MENUNGGU KONFIRMASI'
                };

                fputcsv($handle, [
                    $index + 1,
                    $p->qr_token,
                    $p->name,
                    $p->company,
                    $p->position,
                    $p->industry ?? '-',
                    $p->sub_industry ?? '-',
                    $p->phone,
                    $p->email ?? '-',
                    $p->status === 'attended' ? 'PRESENT ON SITE' : 'BELUM HADIR',
                    $rsvpLabel,
                    $p->attended_at ? $p->attended_at->format('d/m/Y H:i:s') : '-',
                    $p->rsvp_at ? $p->rsvp_at->format('d/m/Y H:i:s') : '-',
                    $p->created_at->format('d/m/Y H:i:s'),
                ], ';');
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export data pendaftar ke file Excel (.xlsx) via OpenSpout (ringan untuk ribuan baris)
     */
    public function exportExcel(Request $request, ExcelExportService $exporter)
    {
        $activeEvent = Event::currentAdminEvent();
        $fileName = 'laporan_peserta_' . ($activeEvent ? $activeEvent->slug . '_' : 'semua_event_') . date('Y-m-d_His') . '.xlsx';

        $query = Participant::with('event');
        if ($activeEvent) {
            $query->where('event_id', $activeEvent->id);
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company', 'like', "%{$search}%")
                  ->orWhere('position', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('qr_token', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('industry', 'like', "%{$search}%")
                  ->orWhere('sub_industry', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->input('approval_status'));
        }

        if ($request->filled('industry')) {
            $query->where('industry', $request->input('industry'));
        }

        if ($request->input('date') === 'today') {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('rsvp')) {
            if ($request->rsvp === 'pending') {
                $query->where(function ($q) {
                    $q->whereNull('rsvp_status')->orWhere('rsvp_status', 'pending');
                });
            } else {
                $query->where('rsvp_status', $request->input('rsvp'));
            }
        }

        $headers = [
            'No',
            'Event',
            'Kode Tiket QR',
            'Nama Lengkap',
            'Email',
            'Nomor WhatsApp',
            'Perusahaan / Instansi',
            'Jabatan',
            'Industri',
            'Sub-Industri',
            'Status Seleksi',
            'Status Kehadiran',
            'Waktu Check-In',
            'Status RSVP',
            'Tanggal Daftar',
        ];

        $rowsGenerator = (function () use ($query) {
            $no = 1;
            foreach ($query->latest()->cursor() as $p) {
                $rsvpLabel = match($p->rsvp_status) {
                    'attending' => 'Konfirmasi Hadir',
                    'declined' => 'Berhalangan',
                    default => 'Menunggu Konfirmasi',
                };
                $approvalLabel = match($p->approval_status) {
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    default => 'Pending',
                };

                yield [
                    $no++,
                    $p->event?->title ?? '-',
                    $p->qr_token,
                    $p->name,
                    $p->email ?? '-',
                    $p->phone,
                    $p->company,
                    $p->position,
                    $p->industry ?? '-',
                    $p->sub_industry ?? '-',
                    $approvalLabel,
                    $p->status === 'attended' ? 'Present on Site' : 'Belum Hadir',
                    $p->attended_at ? $p->attended_at->format('d/m/Y H:i:s') : '-',
                    $rsvpLabel,
                    $p->created_at ? $p->created_at->format('d/m/Y H:i:s') : '-',
                ];
            }
        })();

        $columnWidths = [
            1 => 8,   // No
            2 => 28,  // Event
            3 => 18,  // Kode Tiket QR
            4 => 28,  // Nama Lengkap
            5 => 30,  // Email
            6 => 20,  // Nomor WhatsApp
            7 => 30,  // Perusahaan / Instansi
            8 => 24,  // Jabatan
            9 => 20,  // Industri
            10 => 24, // Sub-Industri
            11 => 16, // Status Seleksi
            12 => 18, // Status Kehadiran
            13 => 22, // Waktu Check-In
            14 => 22, // Status RSVP
            15 => 22, // Tanggal Daftar
        ];

        return $exporter->streamXlsx($fileName, $headers, $rowsGenerator, $columnWidths);
    }

    /**
     * Download Template Excel (.xlsx) untuk Import Peserta Terdaftar
     */
    public function downloadParticipantsTemplate(ExcelExportService $exporter)
    {
        $headers = ['Nama Lengkap', 'No. HP / WhatsApp', 'Email', 'Perusahaan', 'Jabatan', 'Industri', 'Sub-Industri'];
        $sampleRows = [
            ['Andi Wijaya', '081234567891', 'andi@teknologi.id', 'PT Teknologi Maju', 'VP Engineering', 'Technology', 'Cloud Infrastructure'],
            ['Dewi Lestari', '6281299887766', 'dewi@energi.co.id', 'Energi Nusantara Tbk', 'Director of Strategy', 'Energy', 'Renewable Energy'],
        ];

        $columnWidths = [
            1 => 26, // Nama Lengkap
            2 => 22, // No. HP / WhatsApp
            3 => 28, // Email
            4 => 28, // Perusahaan
            5 => 24, // Jabatan
            6 => 20, // Industri
            7 => 26, // Sub-Industri
        ];

        return $exporter->streamXlsx('template_import_peserta.xlsx', $headers, $sampleRows, $columnWidths);
    }

    /**
     * Preview Upload File Excel/CSV Peserta & Auto-Detect Kolom
     */
    public function previewParticipantsImport(Request $request, ExcelImportService $importer)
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
     * Eksekusi Import File Excel/CSV Peserta ke Database (Batch Insert + Auto-Generate QR Token)
     */
    public function commitParticipantsImport(Request $request, ExcelImportService $importer)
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

            $existingPhones = [];
            $existingEmails = [];
            $existingTokens = [];

            foreach (Participant::select('event_id', 'phone', 'email', 'qr_token')->cursor() as $existing) {
                if ((int) $existing->event_id === (int) $targetEventId) {
                    $pKey = $importer->normalizePhoneKey($existing->phone);
                    if ($pKey !== '') {
                        $existingPhones[$pKey] = true;
                    }
                    if (!empty($existing->email)) {
                        $existingEmails[strtolower(trim($existing->email))] = true;
                    }
                }
                $existingTokens[$existing->qr_token] = true;
            }

            $batch = [];
            $imported = 0;
            $skipped = 0;
            $now = now();

            foreach ($importer->streamMappedRows($filePath, $validated['extension'], $validated['mapping']) as $row) {
                $name = trim($row['name']);
                $phone = trim($row['phone']);
                $email = trim($row['email']);

                if ($name === '' && $phone === '' && $email === '') {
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

                do {
                    $qrToken = 'KD26-' . strtoupper(Str::random(8));
                } while (isset($existingTokens[$qrToken]));
                $existingTokens[$qrToken] = true;

                $batch[] = [
                    'event_id' => $targetEventId,
                    'name' => $name !== '' ? $name : 'Peserta',
                    'phone' => $phone !== '' ? $phone : '-',
                    'email' => $email !== '' ? $email : null,
                    'company' => trim($row['company']) !== '' ? trim($row['company']) : '-',
                    'position' => trim($row['position']) !== '' ? trim($row['position']) : '-',
                    'industry' => trim($row['industry']) !== '' ? trim($row['industry']) : null,
                    'sub_industry' => trim($row['sub_industry']) !== '' ? trim($row['sub_industry']) : null,
                    'qr_token' => $qrToken,
                    'status' => 'registered',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $imported++;

                if (count($batch) >= 500) {
                    Participant::insert($batch);
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                Participant::insert($batch);
            }

            return response()->json([
                'success' => true,
                'imported_count' => $imported,
                'skipped_count' => $skipped,
                'message' => "Berhasil mengimport {$imported} peserta baru" . ($skipped > 0 ? " ({$skipped} baris dilewati karena kosong/duplikat)." : '.'),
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
     * Halaman Layar Sambutan TV / Display Mode
     */
    public function displayScreen()
    {
        $recentAttended = Participant::where('status', 'attended')
            ->orderByDesc('attended_at')
            ->limit(5)
            ->get();

        $stats = [
            'total' => Participant::count(),
            'attended' => Participant::where('status', 'attended')->count(),
        ];

        $displaySettings = [
            'welcome_text' => Setting::get('display_welcome_text', 'Selamat Datang di'),
            'event_title' => Setting::get('display_event_title', Setting::get('event_title', 'Wonderful 2026')),
            'instruction_text' => Setting::get('display_instruction_text', 'Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time.'),
        ];

        return view('admin.display', compact('recentAttended', 'stats', 'displaySettings'));
    }

    /**
     * Endpoint Polling Real-time Checkin Terbaru untuk Layar TV
     */
    public function latestCheckin(Request $request)
    {
        $lastTime = $request->query('last_time');
        $query = Participant::where('status', 'attended');

        if ($lastTime) {
            try {
                $query->where('attended_at', '>', \Carbon\Carbon::parse($lastTime));
            } catch (\Exception $e) {
                // fallback jika format parse error
            }
        }

        $latest = $query->orderByDesc('attended_at')->first();
        $totalAttended = Participant::where('status', 'attended')->count();
        $totalRegistered = Participant::count();

        return response()->json([
            'has_new' => (bool)$latest,
            'participant' => $latest ? [
                'id' => $latest->id,
                'name' => $latest->name,
                'company' => $latest->company ?? '-',
                'position' => $latest->position ?? '-',
                'time' => $latest->attended_at ? $latest->attended_at->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB' : now()->timezone('Asia/Jakarta')->format('H:i:s') . ' WIB',
                'attended_at_raw' => $latest->attended_at ? $latest->attended_at->toIso8601String() : now()->toIso8601String(),
            ] : null,
            'stats' => [
                'attended' => $totalAttended,
                'total' => $totalRegistered,
            ]
        ]);
    }
}
