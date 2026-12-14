<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An order can target a PDF document (manual-payment purchase), like quiz_id/quiz_bundle_id. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'pdf_id')) {
                $table->foreignId('pdf_id')->nullable()->after('quiz_bundle_id')->constrained('pdfs')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'pdf_id')) {
                $table->dropConstrainedForeignId('pdf_id');
            }
        });
    }
};
