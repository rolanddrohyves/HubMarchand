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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_trade_item')->default(false)->after('image_path');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('transaction_type', 20)->default('sale')->after('source');
            $table->string('trade_in_name')->nullable()->after('discount_amount');
            $table->string('trade_in_barcode', 100)->nullable()->after('trade_in_name');
            $table->unsignedBigInteger('trade_in_value')->default(0)->after('trade_in_barcode');
            $table->foreignId('trade_in_product_id')
                ->nullable()
                ->after('trade_in_value')
                ->constrained('products')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['trade_in_product_id']);
            $table->dropColumn([
                'transaction_type',
                'trade_in_name',
                'trade_in_barcode',
                'trade_in_value',
                'trade_in_product_id',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('is_trade_item');
        });
    }
};
