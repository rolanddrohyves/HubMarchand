<?php

use App\Models\Courier;
use App\Models\DeliverySettlement;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;

test('delivery dashboard shows orders and can assign a courier', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $courier = Courier::create(['store_id' => $store->id, 'name' => 'Moussa Livraison', 'phone' => '770000000']);
    $order = SalesOrder::factory()->create(['store_id' => $store->id, 'fulfillment_status' => 'ready']);

    $this->actingAs($user)->get('/livraisons')->assertOk()->assertSee('Moussa Livraison');
    $response = $this->actingAs($user)->put("/livraisons/commandes/{$order->id}", [
        'fulfillment_status' => 'in_transit',
        'courier_id' => $courier->id,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('sales_orders', ['id' => $order->id, 'courier_id' => $courier->id, 'fulfillment_status' => 'in_transit']);
});

test('courier and delivery zone are isolated to the current store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $otherStore = Store::factory()->create();
    $otherCourier = Courier::create(['store_id' => $otherStore->id, 'name' => 'Autre livreur']);
    $order = SalesOrder::factory()->create(['store_id' => $store->id]);

    $response = $this->actingAs($user)->put("/livraisons/commandes/{$order->id}", [
        'fulfillment_status' => 'in_transit',
        'courier_id' => $otherCourier->id,
    ]);

    $response->assertSessionHasErrors('courier_id');
});

test('courier settlements record the payment method and receipt date', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $courier = Courier::create(['store_id' => $store->id, 'name' => 'Awa Livraison']);

    $this->actingAs($user)->post('/livraisons/rapprochements', [
        'courier_id' => $courier->id,
        'amount' => 18500,
        'payment_method' => 'mobile_money',
        'settled_at' => today()->addDay()->toDateString(),
    ])->assertSessionHasErrors('settled_at');

    $this->actingAs($user)->post('/livraisons/rapprochements', [
        'courier_id' => $courier->id,
        'amount' => 18500,
        'payment_method' => 'mobile_money',
        'settled_at' => today()->toDateString(),
        'note' => 'Versement du jour',
    ])->assertRedirect();

    $this->assertDatabaseHas('delivery_settlements', [
        'store_id' => $store->id,
        'courier_id' => $courier->id,
        'amount' => 18500,
        'payment_method' => 'mobile_money',
        'note' => 'Versement du jour',
    ]);
    expect(DeliverySettlement::query()->where('store_id', $store->id)->firstOrFail()->settled_at->toDateString())
        ->toBe(today()->toDateString());

    expect(DeliverySettlement::query()->where('store_id', $store->id)->sum('amount'))->toBe(18500);
    $this->actingAs($user)->get('/livraisons')
        ->assertOk()
        ->assertSee('Versements reçus des livreurs')
        ->assertSee('Mobile Money')
        ->assertSee('Versement du jour');
});
