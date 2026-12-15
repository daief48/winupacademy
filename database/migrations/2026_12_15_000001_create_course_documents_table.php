<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('path');
            $table->unsignedBigInteger('size')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['course_id', 'sort']);
        });

        // Additive migration of existing single brochures into the new multi-PDF list — no data is
        // removed: the brochure column is left untouched, each brochure simply becomes a document too.
        foreach (DB::table('courses')->whereNotNull('brochure')->get() as $course) {
            DB::table('course_documents')->insert([
                'course_id' => $course->id,
                'title' => 'Syllabus',
                'path' => $course->brochure,
                'sort' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_documents');
    }
};
