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
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->string('payment_method')->default('cash')->after('amount');
        });

        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->date('closed_on');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'closed_on']);
        });

        Schema::create('cash_closing_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_closing_id')->constrained()->cascadeOnDelete();
            $table->string('payment_method');
            $table->unsignedBigInteger('expected_amount')->default(0);
            $table->unsignedBigInteger('counted_amount')->default(0);
            $table->bigInteger('variance_amount')->default(0);
            $table->timestamps();
            $table->unique(['cash_closing_id', 'payment_method']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_closing_lines');
        Schema::dropIfExists('cash_closings');
        Schema::table('credit_payments', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
