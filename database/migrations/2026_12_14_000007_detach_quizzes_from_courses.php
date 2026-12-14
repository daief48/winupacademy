<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Quizzes are a standalone product, fully decoupled from courses. Detach any quiz still linked to
     * a course or module (the schema already allows null here). One-way: old links are not restored.
     */
    public function up(): void
    {
        DB::table('quizzes')
            ->whereNotNull('course_id')
            ->orWhereNotNull('module_id')
            ->update(['course_id' => null, 'module_id' => null]);
    }

    public function down(): void
    {
        // No-op: the original course/module associations are not kept.
    }
};
