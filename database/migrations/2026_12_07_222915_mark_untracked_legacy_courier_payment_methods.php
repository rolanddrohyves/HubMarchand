<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $migrationStartedAt = now();

        DB::table('delivery_settlements')
            ->where('payment_method', 'cash')
            ->where(function ($query) use ($migrationStartedAt): void {
                $query->whereNull('created_at')
                    ->orWhere('created_at', '<', $migrationStartedAt);
            })
            ->update(['payment_method' => 'unknown']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('delivery_settlements')
            ->where('payment_method', 'unknown')
            ->update(['payment_method' => 'cash']);
    }
};
