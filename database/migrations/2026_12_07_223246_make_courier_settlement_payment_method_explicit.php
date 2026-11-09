<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('delivery_settlements', function (Blueprint $table): void {
            $table->string('payment_method')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('delivery_settlements')
            ->whereNull('payment_method')
            ->update(['payment_method' => 'unknown']);

        Schema::table('delivery_settlements', function (Blueprint $table): void {
            $table->string('payment_method')->default('cash')->nullable(false)->change();
        });
    }
};
