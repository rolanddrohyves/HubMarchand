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
        Schema::table('cash_closing_lines', function (Blueprint $table) {
            $table->unsignedBigInteger('opening_amount')->default(0)->after('expected_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_closing_lines', function (Blueprint $table) {
            $table->dropColumn('opening_amount');
        });
    }
};
