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
        Schema::table('stores', function (Blueprint $table): void {
            $table->string('subscription_billing_cycle')->nullable()->after('subscription_ends_at');
            $table->timestamp('trial_ends_at')->nullable()->after('subscription_billing_cycle');
            $table->timestamp('trial_used_at')->nullable()->after('trial_ends_at');
        });

        Schema::create('subscription_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('request_type');
            $table->string('billing_cycle')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_reference', 150)->nullable();
            $table->string('plan_name_snapshot');
            $table->unsignedInteger('amount_snapshot')->default(0);
            $table->string('status')->default('pending');
            $table->text('review_note')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index(['status', 'requested_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_requests');

        Schema::table('stores', function (Blueprint $table): void {
            $table->dropColumn([
                'subscription_billing_cycle',
                'trial_ends_at',
                'trial_used_at',
            ]);
        });
    }
};
