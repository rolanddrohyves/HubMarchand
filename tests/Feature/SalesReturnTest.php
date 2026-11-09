<?php

use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\Store;
use App\Models\User;

test('paid sale return restores stock and refunds the original sale value in cash', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3, 'unit_price' => 10000]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'payment_method' => 'card',
        'total_amount' => 20000,
        'paid_amount' => 20000,
    ]);
    $item = SalesOrderItem::query()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'original_unit_price' => 10000,
        'unit_price' => 10000,
        'unit_cost' => 6000,
        'line_total' => 20000,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Article défectueux',
        'items' => [['sales_order_item_id' => $item->id, 'quantity' => 1]],
    ])->assertRedirect();

    expect($product->fresh()->stock_quantity)->toBe(4)
        ->and($order->fresh()->returned_amount)->toBe(10000)
        ->and($order->fresh()->outstandingAmount())->toBe(0);
    $this->assertDatabaseHas('sales_returns', [
        'sales_order_id' => $order->id,
        'total_amount' => 10000,
        'cash_refund_amount' => 10000,
        'debt_reduction_amount' => 0,
        'credit_issued_amount' => 0,
    ]);
    $this->assertDatabaseHas('stock_movements', [
        'product_id' => $product->id,
        'type' => 'entry',
        'quantity' => 1,
        'stock_after' => 4,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Deuxième retour excessif',
        'items' => [['sales_order_item_id' => $item->id, 'quantity' => 2]],
    ])->assertSessionHasErrors('items.0.quantity');

    expect($product->fresh()->stock_quantity)->toBe(4)
        ->and(SalesReturn::query()->where('sales_order_id', $order->id)->count())->toBe(1);
});

test('partial returns refund the exact total after an order-wide discount', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 3,
        'unit_price' => 1000,
    ]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => 1000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]],
        'discount_type' => 'fixed',
        'discount_value' => 1,
    ])->assertRedirect('/caisse');

    $order = SalesOrder::query()->where('store_id', $store->id)->firstOrFail();
    $item = $order->items()->firstOrFail();

    foreach (range(1, 3) as $returnNumber) {
        $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
            'reason' => "Retour partiel {$returnNumber}",
            'items' => [['sales_order_item_id' => $item->id, 'quantity' => 1]],
        ])->assertRedirect();
    }

    expect($order->fresh()->returned_amount)->toBe(2999)
        ->and($order->returns()->sum('cash_refund_amount'))->toBe(2999)
        ->and($order->returns()->with('items')->get()->flatMap->items->sum('line_total'))->toBe(2999)
        ->and($product->fresh()->stock_quantity)->toBe(3);
});

test('credit sale returns reduce the debt and issue a redeemable customer credit for excess', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $returnedProduct = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 2, 'unit_price' => 10000]);
    $creditPurchase = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'status' => 'pending',
        'payment_method' => 'credit',
        'total_amount' => 20000,
        'paid_amount' => 5000,
    ]);
    $returnedItem = SalesOrderItem::query()->create([
        'sales_order_id' => $creditPurchase->id,
        'product_id' => $returnedProduct->id,
        'quantity' => 2,
        'original_unit_price' => 10000,
        'unit_price' => 10000,
        'unit_cost' => 6000,
        'line_total' => 20000,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$creditPurchase->id}/retours", [
        'reason' => 'Retour partiel',
        'items' => [['sales_order_item_id' => $returnedItem->id, 'quantity' => 1]],
    ])->assertRedirect();
    expect($creditPurchase->fresh()->outstandingAmount())->toBe(5000);
    $this->assertDatabaseHas('sales_returns', [
        'sales_order_id' => $creditPurchase->id,
        'debt_reduction_amount' => 10000,
        'credit_issued_amount' => 0,
        'cash_refund_amount' => 0,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$creditPurchase->id}/retours", [
        'reason' => 'Retour du solde',
        'items' => [['sales_order_item_id' => $returnedItem->id, 'quantity' => 1]],
    ])->assertRedirect();

    $credit = CustomerCredit::query()->where('customer_id', $customer->id)->firstOrFail();
    expect($creditPurchase->fresh()->outstandingAmount())->toBe(0)
        ->and($creditPurchase->fresh()->status)->toBe('paid')
        ->and($returnedProduct->fresh()->stock_quantity)->toBe(4)
        ->and($credit->amount)->toBe(5000)
        ->and($credit->remaining_amount)->toBe(5000);

    $insufficientProduct = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 1, 'unit_price' => 6000]);
    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'payment_method' => 'store_credit',
        'customer_id' => $customer->id,
        'items' => [['product_id' => $insufficientProduct->id, 'quantity' => 1]],
    ])->assertSessionHasErrors('payment_method');
    expect($insufficientProduct->fresh()->stock_quantity)->toBe(1)
        ->and(SalesOrder::query()->where('payment_method', 'store_credit')->exists())->toBeFalse()
        ->and($credit->fresh()->remaining_amount)->toBe(5000);

    $saleProduct = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3, 'unit_price' => 5000]);
    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'payment_method' => 'store_credit',
        'customer_id' => $customer->id,
        'items' => [['product_id' => $saleProduct->id, 'quantity' => 1]],
    ])->assertRedirect('/caisse');

    $newOrder = SalesOrder::query()->where('payment_method', 'store_credit')->firstOrFail();
    expect($newOrder->status)->toBe('paid')
        ->and($newOrder->customer_name)->toBe($customer->name)
        ->and($newOrder->paid_amount)->toBe(5000)
        ->and($credit->fresh()->remaining_amount)->toBe(0)
        ->and($newOrder->creditRedemptions()->sum('amount'))->toBe(5000);
});

test('unpaid order can be returned and cancelled without restoring returned stock twice', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3, 'unit_price' => 10000]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'pending',
        'payment_method' => 'cash',
        'total_amount' => 20000,
        'paid_amount' => 0,
    ]);
    $item = SalesOrderItem::query()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'original_unit_price' => 10000,
        'unit_price' => 10000,
        'unit_cost' => 6000,
        'line_total' => 20000,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Article inutilisé',
        'items' => [['sales_order_item_id' => $item->id, 'quantity' => 1]],
    ])->assertRedirect();
    expect($order->fresh()->outstandingAmount())->toBe(10000)
        ->and($product->fresh()->stock_quantity)->toBe(4);

    $cancelPayload = ['status' => 'cancelled', 'fulfillment_status' => 'pending'];
    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", $cancelPayload)->assertRedirect();
    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", $cancelPayload)->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($order->fresh()->outstandingAmount())->toBe(0)
        ->and($product->fresh()->stock_quantity)->toBe(5)
        ->and($product->movements()->where('type', 'entry')->sum('quantity'))->toBe(2);
});

test('sales returns cannot be accessed across stores', function () {
    $user = User::factory()->create();
    $otherStore = Store::factory()->create();
    $order = SalesOrder::factory()->create(['store_id' => $otherStore->id]);

    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Cross-store request',
        'items' => [],
    ])->assertNotFound();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
