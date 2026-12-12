<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $plans = [
            [
                'name' => 'Essentiel',
                'monthly_price' => 5000,
                'annual_price' => 50000,
                'product_limit' => 100,
                'ai_included' => false,
                'payment_methods' => ['mobile_money', 'card'],
                'included_modules' => ['stock', 'pos', 'analytics', 'crm'],
            ],
            [
                'name' => 'Pro',
                'monthly_price' => 20000,
                'annual_price' => 200000,
                'product_limit' => 1000,
                'ai_included' => true,
                'payment_methods' => ['mobile_money', 'card'],
                'included_modules' => ['stock', 'pos', 'analytics', 'shop', 'crm', 'delivery', 'copilot'],
            ],
            [
                'name' => 'Business',
                'monthly_price' => 40000,
                'annual_price' => 400000,
                'product_limit' => null,
                'ai_included' => true,
                'payment_methods' => ['mobile_money', 'card'],
                'included_modules' => ['stock', 'pos', 'analytics', 'shop', 'crm', 'delivery', 'invoice', 'copilot'],
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('subscription_plans')->updateOrInsert(
                ['name' => $plan['name']],
                [
                    ...$plan,
                    'payment_methods' => json_encode($plan['payment_methods'], JSON_THROW_ON_ERROR),
                    'included_modules' => json_encode($plan['included_modules'], JSON_THROW_ON_ERROR),
                    'is_renewable' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('subscription_plans')
            ->whereIn('name', ['Pro', 'Business'])
            ->update(['is_active' => false, 'updated_at' => now()]);

        DB::table('subscription_plans')
            ->where('name', 'Essentiel')
            ->update([
                'monthly_price' => 3000,
                'annual_price' => 30000,
                'product_limit' => 50,
                'ai_included' => false,
                'payment_methods' => json_encode(['mobile_money', 'card'], JSON_THROW_ON_ERROR),
                'included_modules' => json_encode(['stock', 'pos', 'analytics', 'shop', 'crm', 'delivery', 'invoice'], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
    }
};
