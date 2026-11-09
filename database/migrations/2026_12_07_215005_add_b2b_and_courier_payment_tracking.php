<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('delivery_settlements', function (Blueprint $table) {
            $table->string('payment_method')->default('cash')->after('amount');
            $table->index(['store_id', 'settled_at'], 'delivery_settlements_store_date_idx');
        });

        Schema::create('b2b_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('b2b_document_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method');
            $table->date('paid_at');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['b2b_document_id', 'paid_at'], 'b2b_payments_document_date_idx');
            $table->index(['payment_method', 'paid_at'], 'b2b_payments_method_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('b2b_payments');
        Schema::table('delivery_settlements', function (Blueprint $table) {
            $table->dropIndex('delivery_settlements_store_date_idx');
            $table->dropColumn('payment_method');
        });
    }
};
