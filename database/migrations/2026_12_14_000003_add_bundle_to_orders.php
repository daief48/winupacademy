<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An order may target a course, a single quiz, or now a quiz bundle. Exactly one is set. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('quiz_bundle_id')->nullable()->after('quiz_id')->constrained('quiz_bundles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['quiz_bundle_id']);
            $table->dropColumn('quiz_bundle_id');
        });
    }
};
