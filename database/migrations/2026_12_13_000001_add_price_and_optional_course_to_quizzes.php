<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quizzes become standalone, sellable items: they may exist without a course and a premium
 * quiz carries its own price. (Course selling is deferred; a quiz keeps an optional course
 * only as a grouping.)
 */
return new class extends Migration
{
    public function up(): void
    {
        // Drop the existing cascade FK before changing nullability (MySQL needs the FK gone first).
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->change();
            // A standalone quiz survives its course being removed (becomes course-less), not deleted.
            $table->foreign('course_id')->references('id')->on('courses')->nullOnDelete();
            $table->decimal('price', 10, 2)->nullable()->after('access');
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
            $table->dropColumn('price');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable(false)->change();
            $table->foreign('course_id')->references('id')->on('courses')->cascadeOnDelete();
        });
    }
};
