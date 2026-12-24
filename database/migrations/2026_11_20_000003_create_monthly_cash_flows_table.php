<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_cash_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->unsignedBigInteger('opening_cash');
            $table->unsignedBigInteger('cash_received');
            $table->unsignedBigInteger('cash_paid');
            $table->unsignedBigInteger('customer_invoices');
            $table->unsignedBigInteger('supplier_bills');
            $table->timestamps();
            $table->unique(['business_profile_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_cash_flows');
    }
};
