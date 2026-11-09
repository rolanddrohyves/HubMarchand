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
        Schema::table('sales_orders_and_items', function (Blueprint $table) {
            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('subtotal_amount')->default(0);
                $table->string('discount_type', 20)->default('none');
                $table->decimal('discount_value', 8, 3)->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
            });

            Schema::table('sales_order_items', function (Blueprint $table): void {
                $table->unsignedBigInteger('original_unit_price')->default(0);
                $table->string('discount_type', 20)->default('none');
                $table->decimal('discount_value', 8, 3)->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('line_total')->default(0);
            });

            DB::table('sales_orders')->update([
                'subtotal_amount' => DB::raw('total_amount'),
            ]);
            DB::table('sales_order_items')->update([
                'original_unit_price' => DB::raw('unit_price'),
                'line_total' => DB::raw('unit_price * quantity'),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders_and_items', function (Blueprint $table) {
            Schema::table('sales_order_items', function (Blueprint $table): void {
                $table->dropColumn([
                    'original_unit_price',
                    'discount_type',
                    'discount_value',
                    'discount_amount',
                    'line_total',
                ]);
            });

            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->dropColumn([
                    'subtotal_amount',
                    'discount_type',
                    'discount_value',
                    'discount_amount',
                ]);
            });
        });
    }
};
