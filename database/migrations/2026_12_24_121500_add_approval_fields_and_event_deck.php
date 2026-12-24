<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('pending')->after('status');
            $table->timestamp('approved_at')->nullable()->after('approval_status');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('event_deck_path')->nullable()->after('flyer_fit');
        });

        // Data peserta lama otomatis diset approved agar tidak terblokir
        DB::table('participants')->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('event_deck_path');
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'approved_at', 'rejection_reason']);
        });
    }
};
