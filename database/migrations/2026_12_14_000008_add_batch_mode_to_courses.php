<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Whether a course runs as an online or an offline batch; shown to students as a small tag. */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('batch_mode', 20)->nullable()->after('duration_label');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('batch_mode');
        });
    }
};
