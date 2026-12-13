<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An order may now be for a single quiz instead of a course, so course_id becomes optional and a
 * nullable quiz_id is added. Exactly one of the two is set; the application enforces that.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->change();
            $table->foreign('course_id')->references('id')->on('courses')->restrictOnDelete();
            $table->foreignId('quiz_id')->nullable()->after('course_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['quiz_id']);
            $table->dropColumn('quiz_id');
            $table->dropForeign(['course_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable(false)->change();
            $table->foreign('course_id')->references('id')->on('courses')->restrictOnDelete();
        });
    }
};
