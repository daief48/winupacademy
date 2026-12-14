<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PDF library: browsable categories of documents. Some are free (open to anyone after login is not
 * even required to read a free one), some are paid — bought through the same manual-payment, no-login
 * flow as a paid quiz. A pdf_grant is the per-document entitlement granted when the admin approves a
 * payment. PDFs are view-only (served inline through a gated route), never downloaded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdf_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 190)->unique();
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('pdfs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('pdf_categories')->nullOnDelete();
            $table->string('title', 190);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->string('access', 10)->default('free');     // free | premium
            $table->decimal('price', 10, 2)->nullable();        // required when premium
            $table->string('file_path', 255);                   // private disk path (not web-accessible)
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pdf_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pdf_id')->constrained('pdfs')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 10)->default('active');    // active | revoked
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'pdf_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_grants');
        Schema::dropIfExists('pdfs');
        Schema::dropIfExists('pdf_categories');
    }
};
