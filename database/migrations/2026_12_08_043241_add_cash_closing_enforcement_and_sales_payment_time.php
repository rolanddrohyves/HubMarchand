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
        Schema::table('stores', function (Blueprint $table): void {
            $table->date('cash_closing_required_from')->nullable()->after('timezone');
        });

        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->timestamp('paid_at')->nullable()->after('paid_amount');
            $table->index(['store_id', 'paid_at'], 'sales_orders_store_paid_at_index');
        });

        DB::table('stores')
            ->select(['id', 'timezone'])
            ->orderBy('id')
            ->chunkById(200, function ($stores): void {
                foreach ($stores as $store) {
                    DB::table('stores')
                        ->where('id', $store->id)
                        ->update([
                            'cash_closing_required_from' => now($store->timezone ?: config('app.timezone'))->toDateString(),
                        ]);
                }
            });

        DB::table('sales_orders')
            ->where('paid_amount', '>', 0)
            ->update(['paid_at' => DB::raw('ordered_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropIndex('sales_orders_store_paid_at_index');
            $table->dropColumn('paid_at');
        });

        Schema::table('stores', function (Blueprint $table): void {
            $table->dropColumn('cash_closing_required_from');
        });
    }
};
