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
        if (! Schema::hasColumn('products', 'product_type')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('product_type', 30)->default('standard')->after('category');
                $table->string('brand')->nullable()->after('product_type');
                $table->text('description')->nullable()->after('brand');
                $table->string('unit', 50)->default('unité')->after('description');
                $table->json('custom_attributes')->nullable()->after('unit');
            });
        }

        if (! Schema::hasTable('product_components')) {
            Schema::create('product_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('bundle_product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('component_product_id')->constrained('products')->restrictOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
                $table->unique(['bundle_product_id', 'component_product_id']);
                $table->index(['component_product_id', 'bundle_product_id']);
            });
        }

        if (! Schema::hasTable('sales_order_item_components')) {
            Schema::create('sales_order_item_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sales_order_item_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('quantity_per_bundle');
                $table->unsignedBigInteger('unit_cost');
                $table->timestamps();
                $table->unique(['sales_order_item_id', 'product_id'], 'sales_order_item_product_unique');
            });
        } elseif (! Schema::hasIndex('sales_order_item_components', 'sales_order_item_product_unique', 'unique')) {
            Schema::table('sales_order_item_components', function (Blueprint $table): void {
                $table->unique(['sales_order_item_id', 'product_id'], 'sales_order_item_product_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_order_item_components');
        Schema::dropIfExists('product_components');

        if (Schema::hasColumn('products', 'product_type')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn(['product_type', 'brand', 'description', 'unit', 'custom_attributes']);
            });
        }
    }
};
