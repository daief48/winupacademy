<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which quizzes belong to which bundle (many-to-many). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_bundle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['quiz_bundle_id', 'quiz_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_bundle_items');
    }
};
