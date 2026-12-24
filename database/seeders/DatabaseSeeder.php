<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database (Clean C-Level / Wonderful production baseline).
     */
    public function run(): void
    {
        // 8 Akun Admin Wonderful (Super Admin)
        $this->call(UserSeeder::class);

        // Salin file flyer seeder.avif ke public uploads jika ada
        $flyerPath = 'uploads/flyers/seeder.avif';
        $sourceAvif = base_path('seeder.avif');
        $destAvif = public_path($flyerPath);

        if (File::exists($sourceAvif)) {
            File::ensureDirectoryExists(dirname($destAvif));
            File::copy($sourceAvif, $destAvif);
        }

        $title = 'The Executive Roundtable — From AI Ambition to Enterprise Impact';
        $slug = Str::slug($title);

        $eventData = [
            'title' => $title,
            'organizer' => 'Daphne Kusuma, Dina Ernawati Saksono',
            'date' => 'Selasa, 27 Oktober 2026',
            'time' => '15.30 – 19.00 WIB',
            'venue_name' => 'SCBD Area',
            'venue_address' => 'Kecamatan Kebayoran Baru, Daerah Khusus Ibukota Jakarta',
            'maps_url' => 'https://maps.app.goo.gl/Yqf5dogJJoUBUDhL7',
            'maps_iframe' => '<iframe src="https://www.google.com/maps/embed?pb=!1m17!1m12!1m3!1d3966.263687846793!2d106.8098534!3d-6.228925399999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m2!1m1!2zNsKwMTMnNDQuMSJTIDEwNsKwNDgnMzUuNSJF!5e0!3m2!1sid!2sid!4v1790947178610!5m2!1sid!2sid" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
            'dresscode' => 'By invitation only. Kindly confirm your attendance with the GWI team',
            'description' => "AI ambition is easy to announce. Enterprise impact takes leadership.\n\nWhere can AI create meaningful value in your business—and what must change across your people, systems and governance to make it happen?\n\nThe Executive Roundtable — From AI Ambition to Enterprise Impact, convened by Wonderful.ai, brings together approximately 20 C-level leaders across sectors for an invitation-only exchange on the decisions that turn AI potential into operational capability and measurable business outcomes.\n\nThrough a live presentation and demonstration, followed by a strategic roundtable and executive Q&A, explore where AI agents can contribute to enterprise operations, what stands between a promising pilot and wider implementation, and how leaders can pursue efficiency while maintaining trust and accountability.\n\nBring your questions, test your assumptions and exchange perspectives with fellow decision-makers. Continue the conversation over dinner, with fresh insight into what your organisation’s next AI move should be.",
            'flyer' => File::exists($destAvif) ? $flyerPath : '',
            'flyer_fit' => 'contain',
            'display_welcome_text' => 'Selamat Datang di',
            'display_event_title' => 'Wonderful 2026',
            'display_instruction_text' => 'Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time.',
            'registration_deadline_enabled' => true,
            'registration_deadline' => '2026-10-27T15:30',
            'registration_deadline_text' => '27 Oktober 2026, 15:30 WIB',
            'registration_quota' => null,
            'is_active' => true,
        ];

        // Buat Event default jika belum ada di DB
        Event::firstOrCreate(['slug' => $slug], $eventData);

        // Sinkronisasi fallback settings
        Setting::set('event_title', $title);
        Setting::set('event_organizer', $eventData['organizer']);
        Setting::set('event_date', $eventData['date']);
        Setting::set('event_time', $eventData['time']);
        Setting::set('event_venue_name', $eventData['venue_name']);
        Setting::set('event_venue_address', $eventData['venue_address']);
        Setting::set('event_maps_url', $eventData['maps_url']);
        Setting::set('event_maps_iframe', $eventData['maps_iframe']);
        Setting::set('event_dresscode', $eventData['dresscode']);
        Setting::set('event_description', $eventData['description']);
        Setting::set('event_flyer', $eventData['flyer']);
        Setting::set('event_flyer_fit', 'contain');
    }
}
