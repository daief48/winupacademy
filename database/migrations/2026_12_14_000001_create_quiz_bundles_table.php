<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A quiz bundle (package): several paid quizzes sold together for one price. Buying a bundle grants
 * access to every quiz it contains (via quiz_access rows), the same per-quiz entitlement a single
 * paid quiz uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_bundles');
    }
};
