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
        Schema::dropIfExists('cash_closing_lines');
        Schema::dropIfExists('cash_closings');

        Schema::table('stores', function (Blueprint $table): void {
            $table->dropColumn('cash_closing_required_from');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->date('cash_closing_required_from')->nullable()->after('timezone');
        });
    }
};
