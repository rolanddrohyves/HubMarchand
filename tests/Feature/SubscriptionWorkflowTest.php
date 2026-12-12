<?php

use App\Models\PlatformAuditLog;
use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\User;

test('a super admin approval starts the fourteen day Pro trial', function () {
    $this->travelTo('2026-12-01 09:00:00');
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create(['status' => 'pending']);
    $pro = SubscriptionPlan::where('name', 'Pro')->firstOrFail();

    $this->actingAs($merchant)
        ->post(route('subscription.requests.store'), ['request_type' => 'trial'])
        ->assertRedirect()
        ->assertSessionHas('status');

    $subscriptionRequest = SubscriptionRequest::where('store_id', $store->id)->firstOrFail();
    expect($subscriptionRequest->status)->toBe('pending')
        ->and($store->fresh()->subscription_plan_id)->toBeNull();

    $this->travelTo('2026-12-04 09:00:00');
    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin)
        ->put(route('super-admin.subscriptions.approve', $subscriptionRequest))
        ->assertRedirect()
        ->assertSessionHas('status');

    $store->refresh();
    expect($store->subscription_plan_id)->toBe($pro->id)
        ->and($store->status)->toBe('active')
        ->and($store->subscription_started_at->toDateTimeString())->toBe('2026-12-04 09:00:00')
        ->and($store->trial_ends_at->toDateTimeString())->toBe('2026-12-18 09:00:00')
        ->and($store->subscription_ends_at->toDateTimeString())->toBe('2026-12-18 09:00:00')
        ->and($store->trial_used_at)->not->toBeNull();
    expect($subscriptionRequest->fresh()->status)->toBe('approved');
    expect(PlatformAuditLog::where('action', 'subscription.request_approved')->exists())->toBeTrue();

    $this->travelBack();
});

test('merchants submit annual renewal requests for manual approval', function () {
    $this->travelTo('2026-12-01 09:00:00');
    $merchant = User::factory()->create();
    $pro = SubscriptionPlan::where('name', 'Pro')->firstOrFail();
    $currentEnd = now()->addDays(5);
    $store = Store::factory()->for($merchant)->create([
        'status' => 'active',
        'subscription_plan_id' => $pro->id,
        'subscription_started_at' => now()->subMonth(),
        'subscription_ends_at' => $currentEnd,
    ]);

    $this->actingAs($merchant)
        ->post(route('subscription.requests.store'), [
            'request_type' => 'paid',
            'plan_id' => $pro->id,
            'billing_cycle' => 'annual',
            'payment_method' => 'mobile_money',
            'payment_reference' => 'TXN-ANNUAL-4821',
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $subscriptionRequest = SubscriptionRequest::where('store_id', $store->id)->firstOrFail();
    expect($subscriptionRequest->request_type)->toBe('renewal')
        ->and($subscriptionRequest->amount_snapshot)->toBe(200000)
        ->and($subscriptionRequest->status)->toBe('pending');
    expect($store->fresh()->subscription_ends_at->toDateTimeString())->toBe($currentEnd->toDateTimeString());

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin)
        ->put(route('super-admin.subscriptions.approve', $subscriptionRequest))
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($store->fresh()->subscription_billing_cycle)->toBe('annual')
        ->and($store->fresh()->subscription_ends_at->toDateTimeString())->toBe($currentEnd->copy()->addYearNoOverflow()->toDateTimeString())
        ->and($subscriptionRequest->fresh()->status)->toBe('approved');

    $this->travelBack();
});

test('merchants cannot reuse a trial or submit an unsupported payment method', function () {
    $merchant = User::factory()->create();
    $mobileOnlyPlan = SubscriptionPlan::create([
        'name' => 'Mobile uniquement',
        'monthly_price' => 10000,
        'annual_price' => 100000,
        'payment_methods' => ['mobile_money'],
        'is_active' => true,
    ]);
    $store = Store::factory()->for($merchant)->create([
        'status' => 'suspended',
        'trial_used_at' => now()->subMonth(),
    ]);

    $this->actingAs($merchant)
        ->post(route('subscription.requests.store'), ['request_type' => 'trial'])
        ->assertRedirect()
        ->assertSessionHas('error', 'L’essai gratuit est réservé aux boutiques qui n’en ont pas encore bénéficié.');

    $this->actingAs($merchant)
        ->post(route('subscription.requests.store'), [
            'request_type' => 'paid',
            'plan_id' => $mobileOnlyPlan->id,
            'billing_cycle' => 'monthly',
            'payment_method' => 'card',
            'payment_reference' => 'TXN-UNSUPPORTED',
        ])
        ->assertSessionHasErrors(['payment_method']);

    expect($store->subscriptionRequests()->count())->toBe(0);
});

test('only super admins can review subscription requests', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create(['status' => 'pending']);
    $pro = SubscriptionPlan::where('name', 'Pro')->firstOrFail();
    $subscriptionRequest = SubscriptionRequest::create([
        'store_id' => $store->id,
        'subscription_plan_id' => $pro->id,
        'request_type' => 'trial',
        'plan_name_snapshot' => 'Pro',
        'amount_snapshot' => 0,
        'status' => 'pending',
        'requested_at' => now(),
    ]);
    $delegatedAdmin = User::factory()->create(['is_platform_admin' => true]);

    $this->actingAs($delegatedAdmin)
        ->put(route('super-admin.subscriptions.approve', $subscriptionRequest))
        ->assertForbidden();

    expect($subscriptionRequest->fresh()->status)->toBe('pending')
        ->and($store->fresh()->subscription_plan_id)->toBeNull();
});
