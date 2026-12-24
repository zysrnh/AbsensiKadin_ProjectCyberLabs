<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('industry')->nullable()->after('position');
            $table->string('sub_industry')->nullable()->after('industry');
        });

        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            $table->string('industry')->nullable()->after('position');
            $table->string('sub_industry')->nullable()->after('industry');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['industry', 'sub_industry']);
        });

        Schema::table('invitation_guests', function (Blueprint $table) {
            $table->dropColumn(['email', 'industry', 'sub_industry']);
        });
    }
};
