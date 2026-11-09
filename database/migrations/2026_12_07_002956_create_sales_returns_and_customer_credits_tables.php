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
        if (! Schema::hasColumn('sales_orders', 'returned_amount')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->unsignedBigInteger('returned_amount')->default(0)->after('paid_amount');
            });
        }

        if (! Schema::hasColumn('cash_closing_lines', 'refund_amount')) {
            Schema::table('cash_closing_lines', function (Blueprint $table) {
                $table->unsignedBigInteger('refund_amount')->default(0)->after('expected_amount');
            });
        }

        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
                $table->foreignId('processed_by')->constrained('users')->restrictOnDelete();
                $table->string('reference')->unique();
                $table->text('reason');
                $table->unsignedBigInteger('total_amount');
                $table->unsignedBigInteger('debt_reduction_amount')->default(0);
                $table->unsignedBigInteger('cash_refund_amount')->default(0);
                $table->unsignedBigInteger('credit_issued_amount')->default(0);
                $table->timestamp('processed_at');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sales_return_items')) {
            Schema::create('sales_return_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_return_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sales_order_item_id')->constrained()->restrictOnDelete();
                $table->string('product_name');
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('unit_price');
                $table->unsignedBigInteger('unit_cost');
                $table->unsignedBigInteger('line_total');
                $table->timestamps();
                $table->unique(['sales_return_id', 'sales_order_item_id']);
            });
        }

        if (! Schema::hasTable('customer_credits')) {
            Schema::create('customer_credits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained()->restrictOnDelete();
                $table->foreignId('sales_return_id')->unique()->nullable()->constrained()->nullOnDelete();
                $table->string('reference')->unique();
                $table->unsignedBigInteger('amount');
                $table->unsignedBigInteger('remaining_amount');
                $table->timestamp('issued_at');
                $table->text('note')->nullable();
                $table->timestamps();
                $table->index(['customer_id', 'remaining_amount']);
            });
        }

        if (! Schema::hasTable('customer_credit_redemptions')) {
            Schema::create('customer_credit_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_credit_id')->constrained()->restrictOnDelete();
                $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
                $table->unsignedBigInteger('amount');
                $table->timestamps();
            });
        }

        if (! Schema::hasIndex('customer_credit_redemptions', 'credit_redemptions_credit_order_unique')) {
            Schema::table('customer_credit_redemptions', function (Blueprint $table) {
                $table->unique(['customer_credit_id', 'sales_order_id'], 'credit_redemptions_credit_order_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_credit_redemptions');
        Schema::dropIfExists('customer_credits');
        Schema::dropIfExists('sales_return_items');
        Schema::dropIfExists('sales_returns');
        Schema::table('cash_closing_lines', function (Blueprint $table) {
            $table->dropColumn('refund_amount');
        });
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('returned_amount');
        });
    }
};
