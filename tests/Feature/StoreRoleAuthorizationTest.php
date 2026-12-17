<?php

use App\Models\Expense;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Store;
use App\Models\StoreActionRequest;
use App\Models\User;

test('cashier can use the point of sale but cannot enter stock management or store settings', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $seller = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'seller',
    ]);
    $cashier = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'cashier',
    ]);

    $this->actingAs($cashier)->get(route('pos.index'))->assertOk();
    $this->actingAs($cashier)->get(route('inventory.index'))->assertForbidden();
    $this->actingAs($cashier)->get(route('settings'))->assertForbidden();

    $this->actingAs($cashier)->post(route('settings.team.store'), [
        'name' => 'Nouvel employé',
        'email' => 'nouvel.employe@example.com',
        'password' => 'password123',
        'role' => 'supervisor',
    ])->assertForbidden();
    $this->actingAs($cashier)->put(route('settings.team.role.update', $seller), [
        'role' => 'supervisor',
    ])->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'nouvel.employe@example.com']);
    expect($seller->fresh()->role)->toBe('seller');
});

test('store owner can change a team member role', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $member = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'seller',
    ]);

    $this->actingAs($owner)
        ->put(route('settings.team.role.update', $member), ['role' => 'cashier'])
        ->assertRedirect()
        ->assertSessionHas('status', 'Rôle du membre mis à jour.');

    expect($member->fresh()->role)->toBe('cashier');
});

test('legacy team administrators retain supervisor modules but cannot manage the store', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $legacyAdmin = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'admin',
    ]);

    $this->actingAs($legacyAdmin)->get(route('inventory.index'))->assertOk();
    $this->actingAs($legacyAdmin)->get(route('settings'))->assertForbidden();
    $this->actingAs($legacyAdmin)->get(route('subscription.index'))->assertForbidden();
});

test('employee deletion requires owner approval before the product is deleted', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $supervisor = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'supervisor',
    ]);
    $product = Product::factory()->create(['store_id' => $store->id]);

    $this->actingAs($supervisor)
        ->from(route('inventory.index'))
        ->delete(route('inventory.products.destroy', $product), [
            'reason' => 'Le produit a été ajouté par erreur.',
        ])
        ->assertRedirect(route('inventory.index'))
        ->assertSessionHas('status', 'Demande de suppression envoyée au propriétaire de la boutique.');

    $actionRequest = StoreActionRequest::query()->where('subject_id', $product->id)->firstOrFail();
    $this->assertModelExists($product);
    expect($actionRequest->status)->toBe('pending')
        ->and($actionRequest->requested_by)->toBe($supervisor->id)
        ->and($actionRequest->reason)->toBe('Le produit a été ajouté par erreur.');

    $this->actingAs($owner)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('Demandes de suppression à approuver')
        ->assertSee($product->name)
        ->assertSee($supervisor->name)
        ->assertSee('Le produit a été ajouté par erreur.');

    $this->actingAs($owner)
        ->post(route('settings.action-requests.approve', $actionRequest))
        ->assertRedirect()
        ->assertSessionHas('status', 'Demande approuvée et suppression effectuée.');

    $this->assertModelMissing($product);
    expect($actionRequest->fresh()->status)->toBe('approved')
        ->and($actionRequest->fresh()->reviewed_by)->toBe($owner->id);
});

test('owner approval archives an employee-requested product with sales history', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $employee = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'supervisor',
    ]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id]);
    $item = SalesOrderItem::factory()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($employee)
        ->from(route('inventory.index'))
        ->delete(route('inventory.products.destroy', $product), [
            'reason' => 'Le produit ne sera plus commercialisé.',
        ])
        ->assertRedirect(route('inventory.index'));

    $actionRequest = StoreActionRequest::query()->where('subject_id', $product->id)->firstOrFail();
    $this->actingAs($owner)
        ->post(route('settings.action-requests.approve', $actionRequest))
        ->assertRedirect()
        ->assertSessionHas('status', 'Demande approuvée. Le produit a été archivé et son historique est conservé.');

    $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => false]);
    $this->assertDatabaseHas('sales_order_items', ['id' => $item->id, 'product_id' => $product->id]);
});

test('employee expense deletion request can be rejected without deleting the expense', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $supervisor = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'supervisor',
    ]);
    $expense = Expense::factory()->create(['store_id' => $store->id]);

    $this->actingAs($supervisor)
        ->from(route('analytics.index'))
        ->delete(route('analytics.expenses.destroy', $expense))
        ->assertRedirect(route('analytics.index'))
        ->assertSessionHas('status', 'Demande de suppression envoyée au propriétaire de la boutique.');

    $actionRequest = StoreActionRequest::query()->where('subject_id', $expense->id)->firstOrFail();
    expect($actionRequest->requested_by)->toBe($supervisor->id)
        ->and($actionRequest->status)->toBe('pending');

    $this->actingAs($owner)
        ->post(route('settings.action-requests.reject', $actionRequest))
        ->assertRedirect()
        ->assertSessionHas('status', 'Demande de suppression refusée.');

    $this->assertModelExists($expense);
    expect($actionRequest->fresh()->status)->toBe('rejected')
        ->and($actionRequest->fresh()->reviewed_by)->toBe($owner->id);
});

test('employees cannot approve another store deletion request', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $employee = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'supervisor',
    ]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $actionRequest = $store->actionRequests()->create([
        'requested_by' => $employee->id,
        'action' => 'delete',
        'subject_type' => 'product',
        'subject_id' => $product->id,
        'subject_label' => $product->name,
        'reason' => 'Cette référence n’est plus nécessaire.',
        'reason' => 'Article remplacé par une autre référence.',
    ]);

    $this->actingAs($employee)
        ->post(route('settings.action-requests.approve', $actionRequest))
        ->assertForbidden();

    $this->assertModelExists($product);
    expect($actionRequest->fresh()->status)->toBe('pending');
});
