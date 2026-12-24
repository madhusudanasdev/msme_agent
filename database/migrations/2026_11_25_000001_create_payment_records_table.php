<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('party_name');
            $table->string('reference_number');
            $table->unsignedBigInteger('amount_paise');
            $table->date('due_date');
            $table->enum('status', ['Unpaid', 'Paid'])->default('Unpaid');
            $table->timestamps();
            $table->index(['business_profile_id', 'type', 'status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_records');
    }
};
