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
        Schema::table('store_action_requests', function (Blueprint $table): void {
            $table->text('reason')->nullable()->after('subject_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_action_requests', function (Blueprint $table): void {
            $table->dropColumn('reason');
        });
    }
};
