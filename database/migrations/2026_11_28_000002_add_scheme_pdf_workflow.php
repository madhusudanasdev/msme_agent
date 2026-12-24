<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_scheme_admin')->default(false);
        });

        Schema::table('scheme_passages', function (Blueprint $table) {
            $table->unsignedInteger('page_number')->nullable();
        });

        Schema::create('scheme_pdf_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_document_id')->nullable()->constrained();
            $table->char('base_hash', 64)->nullable();
            $table->json('metadata');
            $table->string('pdf_path')->unique();
            $table->string('extraction_status', 16);
            $table->json('extracted_pages');
            $table->mediumText('reviewed_text');
            $table->unsignedInteger('edit_version')->default(0);
            $table->json('page_numbers');
            $table->string('published_revision', 64)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheme_pdf_drafts');
        Schema::table('scheme_passages', fn (Blueprint $table) => $table->dropColumn('page_number'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_scheme_admin'));
    }
};
