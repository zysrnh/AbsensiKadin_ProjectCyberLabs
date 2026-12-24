<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('organizer')->nullable()->default('Wonderful');
            $table->string('date')->nullable();
            $table->string('time')->nullable();
            $table->string('venue_name')->nullable();
            $table->text('venue_address')->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->text('maps_iframe')->nullable();
            $table->string('dresscode')->nullable();
            $table->text('description')->nullable();
            $table->string('flyer')->nullable();
            $table->string('flyer_fit', 20)->default('contain');
            $table->string('display_welcome_text')->nullable()->default('Selamat Datang di');
            $table->string('display_event_title')->nullable();
            $table->text('display_instruction_text')->nullable();
            $table->boolean('registration_deadline_enabled')->default(false);
            $table->string('registration_deadline')->nullable();
            $table->string('registration_deadline_text')->nullable();
            $table->unsignedInteger('registration_quota')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('super_admin')->after('email');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('id')->constrained('events')->nullOnDelete();
        });

        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('id')->constrained('events')->nullOnDelete();
        });

        // Migrasi data existing dari tabel settings ke Event pertama
        $getSetting = function (string $key, ?string $default = null): ?string {
            $row = DB::table('settings')->where('key', $key)->first();
            return $row ? $row->value : $default;
        };

        $title = $getSetting('event_title', 'The Executive Roundtable — From AI Ambition to Enterprise Impact');
        $slug = Str::slug($title) ?: 'wonderful-2026';

        $eventId = DB::table('events')->insertGetId([
            'slug' => $slug,
            'title' => $title,
            'organizer' => $getSetting('event_organizer', 'Wonderful'),
            'date' => $getSetting('event_date', '27 Oktober 2026'),
            'time' => $getSetting('event_time', '15.30 - 19.00 WIB'),
            'venue_name' => $getSetting('event_venue_name', 'SCBD Area'),
            'venue_address' => $getSetting('event_venue_address', 'SCBD Area, Jakarta Selatan'),
            'maps_url' => $getSetting('event_maps_url', 'https://maps.google.com/?q=SCBD+Jakarta'),
            'maps_iframe' => $getSetting('event_maps_iframe', ''),
            'dresscode' => $getSetting('event_dresscode', 'By invitation only'),
            'description' => $getSetting('event_description', $title),
            'flyer' => $getSetting('event_flyer', ''),
            'flyer_fit' => $getSetting('event_flyer_fit', 'contain') ?: 'contain',
            'display_welcome_text' => $getSetting('display_welcome_text', 'Selamat Datang di'),
            'display_event_title' => $getSetting('display_event_title', 'Wonderful 2026'),
            'display_instruction_text' => $getSetting('display_instruction_text', 'Silakan arahkan tiket QR Anda pada meja registrasi. Layar ini akan otomatis menampilkan verifikasi kehadiran secara real-time.'),
            'registration_deadline_enabled' => $getSetting('registration_deadline_enabled', '0') === '1',
            'registration_deadline' => $getSetting('registration_deadline', '2026-10-27T23:59'),
            'registration_deadline_text' => $getSetting('registration_deadline_text', '27 Oktober 2026, 23:59 WIB'),
            'registration_quota' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kaitkan semua data lama ke event pertama
        DB::table('participants')->whereNull('event_id')->update(['event_id' => $eventId]);
        DB::table('invitation_guests')->whereNull('event_id')->update(['event_id' => $eventId]);
    }

    public function down(): void
    {
        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::dropIfExists('events');
    }
};
