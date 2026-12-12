<?php

use App\Models\B2bDocument;
use App\Models\B2bPayment;
use App\Models\CashClosing;
use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\CustomerCreditRedemption;
use App\Models\PlatformAuditLog;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\SubscriptionExpiredNotification;

test('only super admins can access the platform panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/super-admin')->assertForbidden();
});

test('super admin dashboard displays live merchant totals and registration history', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    Store::factory()->create(['status' => 'active']);
    Store::factory()->create(['status' => 'pending']);

    $this->actingAs($admin)
        ->get(route('super-admin.index'))
        ->assertSee('Nouvelles boutiques')
        ->assertViewHas('merchantCount', 2)
        ->assertViewHas('activeMerchantCount', 1)
        ->assertViewHas('pendingMerchantCount', 1)
        ->assertViewHas('merchantRegistrations', fn ($registrations) => $registrations->count() === 6
            && $registrations->last()['count'] === 2);
});

test('delegated platform admin sees dashboard data only for assigned merchants', function () {
    $admin = User::factory()->create(['is_platform_admin' => true]);
    $assignedStore = Store::factory()->create(['name' => 'Boutique autorisée', 'status' => 'active']);
    $otherStore = Store::factory()->create(['name' => 'Boutique confidentielle', 'status' => 'active']);
    $admin->assignedStores()->attach($assignedStore);

    PlatformAuditLog::create([
        'actor_id' => $admin->id,
        'store_id' => $assignedStore->id,
        'action' => 'merchant.updated',
        'description' => 'Action autorisée',
    ]);
    PlatformAuditLog::create([
        'actor_id' => $admin->id,
        'store_id' => $otherStore->id,
        'action' => 'merchant.updated',
        'description' => 'Action confidentielle',
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.index'))
        ->assertSee('Boutique autorisée')
        ->assertSee('Action autorisée')
        ->assertDontSee('Boutique confidentielle')
        ->assertDontSee('Action confidentielle')
        ->assertViewHas('merchantCount', 1)
        ->assertViewHas('merchantRegistrations', fn ($registrations) => $registrations->last()['count'] === 1);
});

test('super admin branding changes are saved and applied to the platform interface', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->put(route('super-admin.settings.update'), [
            'name' => 'HubMarchand Pro',
            'primary_color' => '#123456',
            'secondary_color' => '#654321',
            'accent_color' => '#abcdef',
            'support_email' => 'support@example.com',
            'support_phone' => '+221 77 000 00 00',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('system_settings', [
        'name' => 'HubMarchand Pro',
        'primary_color' => '#123456',
        'secondary_color' => '#654321',
        'accent_color' => '#abcdef',
        'support_email' => 'support@example.com',
        'support_phone' => '+221 77 000 00 00',
    ]);

    $this->get(route('super-admin.index'))
        ->assertSee('HubMarchand Pro')
        ->assertSee('data-brand-primary="#123456"', false)
        ->assertSee('data-brand-secondary="#654321"', false)
        ->assertSee('data-brand-accent="#abcdef"', false);
});

test('super admin is redirected to the platform panel from the merchant home', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->get(route('accueil'))
        ->assertRedirect(route('super-admin.index'));

    expect($admin->fresh()->store)->toBeNull();
});

test('super admins cannot create a merchant store implicitly', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    expect(fn () => $admin->currentStore())
        ->toThrow(LogicException::class, 'Un Super Admin ne possède pas de boutique marchand.');
});

test('super admins can suspend a merchant and the action is audited', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $merchant->id]);

    $this->actingAs($admin)
        ->put(route('super-admin.merchants.toggle', $store))
        ->assertRedirect()
        ->assertSessionHas('status', 'Boutique suspendue.');

    expect($store->fresh()->status)->toBe('suspended');
    expect(PlatformAuditLog::query()->where('store_id', $store->id)->where('action', 'merchant.suspended')->exists())->toBeTrue();
});

test('super admins cannot activate a pending merchant before approving a subscription', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create([
        'email' => 'pending@example.com',
        'password' => bcrypt('secret123'),
    ]);
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->put(route('super-admin.merchants.toggle', $store))
        ->assertRedirect()
        ->assertSessionHas('error', 'Validez d’abord une demande d’abonnement ou attribuez un forfait avec une échéance valide.');

    expect($store->fresh()->status)->toBe('pending')
        ->and($store->fresh()->subscription_plan_id)->toBeNull();
});

test('super admins create a merchant without requesting a trial', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->post(route('super-admin.merchants.store'), [
            'name' => 'Nouveau marchand',
            'email' => 'marchand@example.com',
            'password' => 'password123',
            'store_name' => 'Boutique Premium',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Compte marchand créé. Le marchand pourra demander l’essai depuis son espace.');

    $merchant = User::where('email', 'marchand@example.com')->firstOrFail();
    expect($merchant->is_super_admin)->toBeFalse();
    expect($merchant->store->subscription_plan_id)->toBeNull()
        ->and($merchant->store->status)->toBe('pending');
    expect($merchant->store->subscriptionRequests()->exists())->toBeFalse();
});

test('super admins can assign a plan to a merchant without a current plan', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $store = Store::factory()->create(['status' => 'pending', 'subscription_plan_id' => null]);
    $plan = SubscriptionPlan::where('name', 'Pro')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('super-admin.merchants'))
        ->assertOk()
        ->assertSee('Attribuer un forfait')
        ->assertSee('name="plan_id"', false);

    $this->actingAs($admin)
        ->put(route('super-admin.merchants.plan', $store), ['plan_id' => $plan->id])
        ->assertRedirect()
        ->assertSessionHas('status', 'Forfait du marchand mis à jour.');

    expect($store->fresh()->subscription_plan_id)->toBe($plan->id)
        ->and($store->fresh()->status)->toBe('active')
        ->and($store->fresh()->subscription_ends_at)->not->toBeNull();
});

test('super admins can view and edit a merchant', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create(['name' => 'Marchand Original']);
    $store = Store::factory()->create(['user_id' => $merchant->id, 'name' => 'Boutique Original']);
    $plan = SubscriptionPlan::create(['name' => 'Pro', 'monthly_price' => 3000, 'annual_price' => 30000, 'product_limit' => 50, 'payment_methods' => ['mobile_money'], 'is_renewable' => true]);

    $this->actingAs($admin)->get(route('super-admin.merchants.show', $store))->assertOk()->assertSee('Boutique Original');
    $this->actingAs($admin)->put(route('super-admin.merchants.update', $store), [
        'name' => 'Marchand Modifié',
        'email' => $merchant->email,
        'store_name' => 'Boutique Modifiée',
        'plan_id' => $plan->id,
    ])->assertRedirect();

    expect($store->fresh()->name)->toBe('Boutique Modifiée')
        ->and($merchant->fresh()->name)->toBe('Marchand Modifié');
});

test('delegated platform admins can edit merchant profiles but cannot change subscriptions', function () {
    $admin = User::factory()->create(['is_platform_admin' => true]);
    $merchant = User::factory()->create(['name' => 'Marchand Original']);
    $plan = SubscriptionPlan::create([
        'name' => 'Essentiel',
        'monthly_price' => 5000,
        'annual_price' => 50000,
        'is_renewable' => true,
    ]);
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'name' => 'Boutique Original',
        'subscription_plan_id' => $plan->id,
        'subscription_started_at' => now()->subMonth(),
        'subscription_ends_at' => now()->addMonth(),
        'status' => 'active',
    ]);
    $admin->assignedStores()->attach($store);
    $otherPlan = SubscriptionPlan::create([
        'name' => 'Pro',
        'monthly_price' => 20000,
        'annual_price' => 200000,
        'is_renewable' => true,
    ]);
    $subscriptionEnd = $store->subscription_ends_at->toDateTimeString();

    $this->actingAs($admin)
        ->get(route('super-admin.merchants.edit', $store))
        ->assertOk()
        ->assertDontSee('name="plan_id"', false)
        ->assertSee('Seul le super administrateur peut gérer les abonnements.');

    $this->put(route('super-admin.merchants.plan', $store), ['plan_id' => $otherPlan->id])
        ->assertForbidden();

    $this->put(route('super-admin.merchants.toggle', $store))
        ->assertForbidden();

    $this->put(route('super-admin.merchants.update', $store), [
        'name' => 'Marchand Modifié',
        'email' => $merchant->email,
        'store_name' => 'Boutique Modifiée',
        'plan_id' => $otherPlan->id,
    ])->assertForbidden();

    $this->put(route('super-admin.merchants.update', $store), [
        'name' => 'Marchand Modifié',
        'email' => $merchant->email,
        'store_name' => 'Boutique Modifiée',
    ])->assertRedirect();

    expect($merchant->fresh()->name)->toBe('Marchand Modifié')
        ->and($store->fresh()->name)->toBe('Boutique Modifiée')
        ->and($store->fresh()->subscription_plan_id)->toBe($plan->id)
        ->and($store->fresh()->subscription_ends_at->toDateTimeString())->toBe($subscriptionEnd)
        ->and($store->fresh()->status)->toBe('active');
});

test('super admins can delete a merchant account and its store', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $merchant->id]);
    $supplier = Supplier::factory()->create(['store_id' => $store->id]);
    PurchaseOrder::factory()->create([
        'store_id' => $store->id,
        'supplier_id' => $supplier->id,
        'user_id' => $merchant->id,
    ]);
    CashClosing::factory()->create([
        'store_id' => $store->id,
        'closed_by' => $merchant->id,
    ]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $bundle = Product::factory()->create([
        'store_id' => $store->id,
        'product_type' => 'bundle',
    ]);
    $bundle->components()->attach($product, ['quantity' => 1]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id]);
    SalesOrderItem::factory()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
    ]);
    SalesReturn::factory()->create([
        'store_id' => $store->id,
        'sales_order_id' => $order->id,
        'processed_by' => $merchant->id,
    ]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $credit = CustomerCredit::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
    ]);
    CustomerCreditRedemption::factory()->create([
        'customer_credit_id' => $credit->id,
        'sales_order_id' => $order->id,
    ]);
    $invoice = B2bDocument::query()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'number' => 'INV-DELETE-001',
        'type' => 'invoice',
        'status' => 'partially_paid',
        'issued_at' => today()->toDateString(),
        'total_amount' => 1000,
        'paid_amount' => 500,
    ]);
    B2bPayment::query()->create([
        'b2b_document_id' => $invoice->id,
        'recorded_by' => $merchant->id,
        'amount' => 500,
        'payment_method' => 'cash',
        'paid_at' => today()->toDateString(),
    ]);

    $this->actingAs($admin)
        ->delete(route('super-admin.merchants.destroy', $store))
        ->assertRedirect(route('super-admin.merchants'))
        ->assertSessionHas('status', 'Compte marchand supprimé.');

    expect(User::find($merchant->id))->toBeNull()
        ->and(Store::find($store->id))->toBeNull();
});

test('super admins can search merchants by store name or owner email', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create(['name' => 'Awa Ndiaye', 'email' => 'awa@example.com']);
    Store::factory()->create(['user_id' => $merchant->id, 'name' => 'Boutique Soleil']);
    $otherMerchant = User::factory()->create(['name' => 'Autre Marchand', 'email' => 'autre@example.com']);
    Store::factory()->create(['user_id' => $otherMerchant->id, 'name' => 'Boutique Nord']);

    $this->actingAs($admin)
        ->get(route('super-admin.merchants', ['search' => 'awa@example.com']))
        ->assertOk()
        ->assertSee('Boutique Soleil')
        ->assertDontSee('Boutique Nord');
});

test('super admins can create a plan with monthly annual and manual payment options', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->post(route('super-admin.plans.store'), [
            'name' => 'Essentiel personnalisé',
            'monthly_price' => 3000,
            'annual_price' => 30000,
            'product_limit' => 50,
            'payment_methods' => ['mobile_money', 'card'],
        ])
        ->assertRedirect();

    $plan = SubscriptionPlan::where('name', 'Essentiel personnalisé')->firstOrFail();
    expect($plan->monthly_price)->toBe(3000)
        ->and($plan->annual_price)->toBe(30000)
        ->and($plan->product_limit)->toBe(50)
        ->and($plan->payment_methods)->toBe(['mobile_money', 'card']);
});

test('super admins can update an unused plan', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $plan = SubscriptionPlan::create(['name' => 'Ancien', 'monthly_price' => 1000, 'annual_price' => 10000, 'product_limit' => 10, 'payment_methods' => ['card']]);

    $this->actingAs($admin)
        ->put(route('super-admin.plans.update', $plan), [
            'name' => 'Essentiel',
            'monthly_price' => 3000,
            'annual_price' => 30000,
            'product_limit' => 50,
            'payment_methods' => ['mobile_money', 'card'],
        ])
        ->assertRedirect();

    expect($plan->fresh()->name)->toBe('Essentiel')
        ->and($plan->fresh()->annual_price)->toBe(30000);
});

test('assigned plans cannot be deleted', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create();
    $plan = SubscriptionPlan::create(['name' => 'Utilisé', 'monthly_price' => 3000, 'annual_price' => 30000, 'product_limit' => 50, 'payment_methods' => ['mobile_money']]);
    Store::factory()->create(['user_id' => $merchant->id, 'subscription_plan_id' => $plan->id]);

    $this->actingAs($admin)
        ->delete(route('super-admin.plans.destroy', $plan))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($plan->fresh())->not->toBeNull();
});

test('super admins can delete an unused plan', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $plan = SubscriptionPlan::create(['name' => 'Temporaire', 'monthly_price' => 3000, 'annual_price' => 30000, 'product_limit' => 50, 'payment_methods' => ['mobile_money']]);

    $this->actingAs($admin)
        ->delete(route('super-admin.plans.destroy', $plan))
        ->assertRedirect()
        ->assertSessionHas('status', 'Forfait supprimé.');

    expect(SubscriptionPlan::find($plan->id))->toBeNull();
});

test('a non renewable free plan cannot be assigned twice to the same merchant', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $merchant = User::factory()->create();
    $plan = SubscriptionPlan::create([
        'name' => 'Gratuit',
        'monthly_price' => 0,
        'annual_price' => 0,
        'product_limit' => 20,
        'payment_methods' => ['mobile_money'],
        'is_renewable' => false,
    ]);
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'subscription_plan_id' => $plan->id,
        'free_plan_used_at' => now()->subMonth(),
        'status' => 'suspended',
    ]);

    $this->actingAs($admin)
        ->put(route('super-admin.merchants.plan', $store), ['plan_id' => $plan->id])
        ->assertRedirect()
        ->assertSessionHas('error', 'Le forfait gratuit est utilisable une seule fois et ne peut pas être renouvelé.');

    expect($store->fresh()->status)->toBe('suspended');
});

test('an inactive subscription blocks merchant access', function () {
    $user = User::factory()->create();
    $plan = SubscriptionPlan::create(['name' => 'Suspendu', 'monthly_price' => 10000, 'is_active' => false]);
    Store::factory()->create(['user_id' => $user->id, 'subscription_plan_id' => $plan->id]);

    $this->actingAs($user)->get(route('accueil'))->assertRedirect(route('subscription.index'));
});

test('expired subscriptions are suspended and notify the merchant', function () {
    Notification::fake();
    $merchant = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'subscription_ends_at' => now()->subMinute(),
        'status' => 'active',
    ]);

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($store->fresh()->status)->toBe('suspended');
    Notification::assertSentTo($merchant, SubscriptionExpiredNotification::class);
});

test('an expired merchant is suspended immediately on the next protected request', function () {
    Notification::fake();
    $merchant = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'subscription_ends_at' => now()->subMinute(),
        'status' => 'active',
    ]);

    $this->actingAs($merchant)->get(route('accueil'))->assertRedirect(route('subscription.index'));

    expect($store->fresh()->status)->toBe('suspended');
    Notification::assertSentTo($merchant, SubscriptionExpiredNotification::class);
});

test('subscription notifications are visible to the merchant account', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $merchant->id,
        'subscription_ends_at' => now()->subMinute(),
        'status' => 'active',
    ]);

    $this->artisan('subscriptions:expire')->assertSuccessful();

    $this->actingAs($merchant)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Abonnement expiré')
        ->assertSee($store->name);
});

test('a subscription plan controls merchant module access', function () {
    $merchant = User::factory()->create();
    $plan = SubscriptionPlan::create([
        'name' => 'Stocks uniquement',
        'monthly_price' => 1000,
        'annual_price' => 10000,
        'payment_methods' => ['mobile_money'],
        'included_modules' => ['stock'],
        'is_active' => true,
    ]);
    Store::factory()->create([
        'user_id' => $merchant->id,
        'subscription_plan_id' => $plan->id,
        'enabled_modules' => ['stock', 'pos'],
    ]);

    $this->actingAs($merchant)->get(route('inventory.index'))->assertOk();
    $this->actingAs($merchant)->get(route('pos.index'))
        ->assertRedirect(route('accueil'))
        ->assertSessionHas('error');
});
