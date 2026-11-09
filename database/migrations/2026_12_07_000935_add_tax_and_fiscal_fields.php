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
        Schema::table('stores', function (Blueprint $table) {
            $table->string('tax_id')->nullable()->after('email');
            $table->string('invoice_prefix', 20)->default('INV')->after('tax_id');
            $table->unsignedTinyInteger('tax_rate')->default(18)->after('invoice_prefix');
        });

        Schema::table('b2b_documents', function (Blueprint $table) {
            $table->unsignedSmallInteger('fiscal_year')->nullable()->after('issued_at');
            $table->unsignedInteger('fiscal_sequence')->nullable()->after('fiscal_year');
            $table->unsignedTinyInteger('tax_rate')->default(0)->after('discount_percent');
            $table->unsignedBigInteger('tax_amount')->default(0)->after('tax_rate');
            $table->unsignedBigInteger('tax_base_amount')->default(0)->after('tax_amount');
            $table->unique(['store_id', 'type', 'fiscal_year', 'fiscal_sequence'], 'b2b_documents_fiscal_sequence_unique');
        });

        Schema::table('b2b_document_items', function (Blueprint $table) {
            $table->unsignedBigInteger('tax_amount')->default(0)->after('line_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('b2b_document_items', function (Blueprint $table) {
            $table->dropColumn('tax_amount');
        });

        Schema::table('b2b_documents', function (Blueprint $table) {
            $table->dropUnique('b2b_documents_fiscal_sequence_unique');
            $table->dropColumn([
                'fiscal_year',
                'fiscal_sequence',
                'tax_rate',
                'tax_amount',
                'tax_base_amount',
            ]);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['tax_id', 'invoice_prefix', 'tax_rate']);
        });
    }
};
