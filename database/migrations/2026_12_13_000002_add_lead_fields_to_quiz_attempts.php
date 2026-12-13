<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free quizzes are taken without an account, but the taker must give name + phone (email optional).
 * Those contact details (the "lead") are stored on the guest attempt for the admin to see.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('guest_name', 120)->nullable()->after('guest_token');
            $table->string('guest_phone', 20)->nullable()->after('guest_name');
            $table->string('guest_email', 190)->nullable()->after('guest_phone');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['guest_name', 'guest_phone', 'guest_email']);
        });
    }
};
