<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheme_documents', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name');
            $table->string('jurisdiction', 10);
            $table->string('state', 100)->nullable();
            $table->string('source_url', 1000);
            $table->string('source_status', 16);
            $table->date('last_reviewed_on');
            $table->date('valid_through')->nullable();
            $table->string('revision', 64);
            $table->char('content_hash', 64);
            $table->json('sectors')->nullable();
            $table->boolean('requires_udyam')->default(false);
            $table->timestamps();
            $table->index(['source_status', 'jurisdiction', 'state']);
        });

        Schema::create('scheme_passages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_document_id')->constrained()->cascadeOnDelete();
            $table->string('stable_id', 100)->unique();
            $table->string('heading', 30);
            $table->text('text');
            $table->unique(['scheme_document_id', 'heading']);
            $table->fullText(['heading', 'text']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheme_passages');
        Schema::dropIfExists('scheme_documents');
    }
};
