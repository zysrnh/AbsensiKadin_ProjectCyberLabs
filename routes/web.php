<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventSettingController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\WaSettingController;
use Illuminate\Support\Facades\Route;

// Halaman Publik: Undangan Digital & Form Registrasi Pendaftaran (Multi-Event & Default Fallback)
Route::get('/', [ParticipantController::class, 'event'])->name('home');
Route::get('/invitation', [ParticipantController::class, 'event'])->name('participants.invitation');
Route::get('/register', [ParticipantController::class, 'create'])->name('participants.create');
Route::post('/register', [ParticipantController::class, 'store'])->name('participants.store');
Route::get('/event/{slug}', [ParticipantController::class, 'event'])->name('events.show');
Route::get('/event/{slug}/register', [ParticipantController::class, 'create'])->name('events.register');
Route::post('/event/{slug}/register', [ParticipantController::class, 'store'])->name('events.store');
Route::get('/requested/{token}', [ParticipantController::class, 'requested'])->name('participants.requested');

// Tiket QR Peserta & Endpoint Raw Image untuk Twilio MediaUrl
Route::get('/ticket/{token}', [ParticipantController::class, 'card'])->name('participants.card');
Route::get('/ticket/{token}/qr-image', [ParticipantController::class, 'qrImage'])->name('participants.qr-image');

// Konfirmasi Kehadiran / RSVP Cepat 1-Klik
Route::get('/rsvp/{token}/{status}', [ParticipantController::class, 'rsvp'])->name('participants.rsvp');

// Webhook Masuk Twilio WhatsApp (Quick Reply / Interactive Messages)
Route::post('/twilio/webhook', [WaSettingController::class, 'handleTwilioWebhook'])->name('twilio.webhook');
Route::post('/api/twilio/webhook', [WaSettingController::class, 'handleTwilioWebhook'])->name('api.twilio.webhook');

// Autentikasi Administrator
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Panel Admin: Diproteksi Middleware Auth
Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::post('/switch-event', [EventSettingController::class, 'switchEvent'])->name('admin.switch-event');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/participants/{participant}/toggle-checkin', [DashboardController::class, 'toggleCheckin'])->name('admin.participants.toggle');
    Route::post('/participants/{participant}/approve', [DashboardController::class, 'approveParticipant'])->name('admin.participants.approve');
    Route::post('/participants/{participant}/reject', [DashboardController::class, 'rejectParticipant'])->name('admin.participants.reject');
    Route::post('/participants/bulk-approve', [DashboardController::class, 'bulkApprove'])->name('admin.participants.bulk-approve');
    Route::post('/participants/{participant}/twilio', [WaSettingController::class, 'blastTwilio'])->name('admin.participants.twilio');
    Route::delete('/participants/{participant}', [DashboardController::class, 'destroy'])->name('admin.participants.destroy');
    Route::post('/participants/bulk-delete', [DashboardController::class, 'bulkDestroy'])->name('admin.participants.bulk-destroy');
    Route::get('/export/csv', [DashboardController::class, 'exportCsv'])->name('admin.export.csv');
    Route::get('/export/excel', [DashboardController::class, 'exportExcel'])->name('admin.export.excel');
    Route::get('/participants/import/template', [DashboardController::class, 'downloadParticipantsTemplate'])->name('admin.participants.import.template');
    Route::post('/participants/import/preview', [DashboardController::class, 'previewParticipantsImport'])->name('admin.participants.import.preview');
    Route::post('/participants/import/commit', [DashboardController::class, 'commitParticipantsImport'])->name('admin.participants.import.commit');
    
    // Cetak ID Card Lanyard / Name Tag Peserta
    Route::get('/participants/id-cards/bulk', [DashboardController::class, 'printBulkIdCards'])->name('admin.participants.id-cards.bulk');
    Route::get('/participants/{participant}/id-card', [DashboardController::class, 'printIdCard'])->name('admin.participants.id-card');
    Route::post('/participants/id-cards/settings', [DashboardController::class, 'saveIdCardSettings'])->name('admin.participants.id-cards.settings.save');
    Route::post('/participants/id-cards/settings/reset', [DashboardController::class, 'resetIdCardSettings'])->name('admin.participants.id-cards.settings.reset');
    
    // Pengaturan Template WA & Twilio
    Route::get('/wa-settings', [WaSettingController::class, 'index'])->name('admin.wa-settings');
    Route::post('/wa-settings', [WaSettingController::class, 'update'])->name('admin.wa-settings.update');
    Route::post('/wa-settings/test', [WaSettingController::class, 'testSend'])->name('admin.wa-settings.test');
    // Kirim & Kelola Undangan Pendaftaran Acara
    Route::get('/invitation', [WaSettingController::class, 'invitationPage'])->name('admin.invitation');
    Route::post('/invitation/send', [WaSettingController::class, 'sendInvitation'])->name('admin.invitation.send');
    Route::post('/invitation/send-bulk', [WaSettingController::class, 'sendBulkInvitation'])->name('admin.invitation.send-bulk');
    Route::post('/invitation/send-bulk-email', [WaSettingController::class, 'sendBulkEmailInvitation'])->name('admin.invitation.send-bulk-email');
    Route::post('/invitation/deadline', [WaSettingController::class, 'updateInvitationDeadline'])->name('admin.invitation.deadline');
    Route::post('/invitation/guests', [WaSettingController::class, 'storeInvitationGuest'])->name('admin.invitation.guests.store');
    Route::post('/invitation/guests/import', [WaSettingController::class, 'importInvitationGuests'])->name('admin.invitation.guests.import');
    Route::get('/invitation/guests/template', [WaSettingController::class, 'downloadGuestsTemplate'])->name('admin.invitation.guests.template');
    Route::get('/invitation/guests/export', [WaSettingController::class, 'exportGuestsExcel'])->name('admin.invitation.guests.export');
    Route::post('/invitation/guests/import-preview', [WaSettingController::class, 'previewGuestsImport'])->name('admin.invitation.guests.import-preview');
    Route::post('/invitation/guests/import-commit', [WaSettingController::class, 'commitGuestsImport'])->name('admin.invitation.guests.import-commit');
    Route::delete('/invitation/guests/{guest}', [WaSettingController::class, 'destroyInvitationGuest'])->name('admin.invitation.guests.destroy');

    // Kirim & Kelola Tiket Presensi QR Peserta
    Route::get('/send-tickets', [WaSettingController::class, 'ticketPage'])->name('admin.tickets');
    Route::post('/send-tickets/send-single', [WaSettingController::class, 'sendSingleTicket'])->name('admin.tickets.send-single');
    Route::post('/send-tickets/send-bulk', [WaSettingController::class, 'sendBulkTicket'])->name('admin.tickets.send-bulk');
    Route::post('/send-tickets/send-bulk-email', [WaSettingController::class, 'sendBulkTicketEmail'])->name('admin.tickets.send-bulk-email');

    // Kirim & Kelola Pengingat (Reminder H-1 / Hari-H dengan RSVP Yes/No)
    Route::get('/reminder', [WaSettingController::class, 'reminderPage'])->name('admin.reminder');
    Route::post('/reminder/settings', [WaSettingController::class, 'saveReminderSettings'])->name('admin.reminder.settings');
    Route::post('/reminder/upload-attachment', [WaSettingController::class, 'uploadReminderAttachment'])->name('admin.reminder.upload-attachment');
    Route::post('/reminder/send-single', [WaSettingController::class, 'sendSingleReminder'])->name('admin.reminder.send-single');
    Route::post('/reminder/send-bulk', [WaSettingController::class, 'sendBulkReminder'])->name('admin.reminder.send-bulk');
    Route::post('/reminder/send-bulk-email', [WaSettingController::class, 'sendBulkReminderEmail'])->name('admin.reminder.send-bulk-email');

    // Upload Flyer WhatsApp AJAX & Saved Message Templates
    Route::post('/wa/upload-flyer', [WaSettingController::class, 'uploadFlyer'])->name('admin.wa.upload-flyer');
    Route::post('/wa/saved-templates', [WaSettingController::class, 'saveCustomMessageTemplate'])->name('admin.wa.saved-templates.save');
    Route::delete('/wa/saved-templates', [WaSettingController::class, 'deleteCustomMessageTemplate'])->name('admin.wa.saved-templates.delete');

    // Pengaturan Acara (Multi-Event)
    Route::get('/event-settings', [EventSettingController::class, 'index'])->name('admin.event-settings');
    Route::post('/event-settings', [EventSettingController::class, 'update'])->name('admin.event-settings.update');
    Route::post('/event-settings/create', [EventSettingController::class, 'store'])->name('admin.event-settings.store');
    Route::delete('/event-settings/{event}', [EventSettingController::class, 'destroy'])->name('admin.event-settings.destroy');

    // Scanner Presensi Admin
    Route::get('/scan', function () {
        $recentAttended = \App\Models\Participant::where('status', 'attended')
            ->orderByDesc('attended_at')
            ->limit(10)
            ->get();
        return view('admin.scan', compact('recentAttended'));
    })->name('admin.scan');

    // Layar Sambutan TV / Live Welcome Screen Real-time
    Route::get('/display', [DashboardController::class, 'displayScreen'])->name('admin.display');
    Route::get('/display/latest', [DashboardController::class, 'latestCheckin'])->name('admin.display.latest');
});

// Shortcut /dashboard langsung ke /admin/dashboard
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard');

// Scanner Absensi Kamera API
Route::get('/scan', [ParticipantController::class, 'scan'])->name('participants.scan');
Route::post('/scan/verify', [ParticipantController::class, 'verifyScan'])->name('participants.scan.verify');

// ─── API Mobile Flutter Scanner ───
Route::prefix('api')->group(function () {
    Route::post('/login', [AuthController::class, 'apiLogin'])->name('api.login');
    Route::get('/events', [ParticipantController::class, 'apiEvents'])->name('api.events');
    Route::post('/scan/verify', [ParticipantController::class, 'verifyScan'])->name('api.scan.verify');
});

// Legacy routes alias
Route::get('/participants', fn () => redirect()->route('admin.dashboard'))->name('participants.index');
Route::delete('/participants/{participant}', [ParticipantController::class, 'destroy'])->name('participants.destroy');
