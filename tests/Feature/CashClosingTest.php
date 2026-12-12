<?php

use App\Models\B2bDocument;
use App\Models\B2bPayment;
use App\Models\CashClosing;
use App\Models\CashClosingLine;
use App\Models\Courier;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\DeliverySettlement;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Store;
use App\Models\User;

test('merchant can close daily cash against sales and customer credit payments', function () {
    $currentTime = now('Africa/Dakar');
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $creditOrder = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'payment_method' => 'credit',
        'status' => 'pending',
        'total_amount' => 12000,
        'paid_amount' => 0,
        'ordered_at' => now(),
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'payment_method' => 'cash',
        'status' => 'paid',
        'total_amount' => 20000,
        'paid_amount' => 20000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    $otherStore = Store::factory()->create();
    SalesOrder::factory()->create([
        'store_id' => $otherStore->id,
        'payment_method' => 'cash',
        'status' => 'paid',
        'total_amount' => 999999,
        'paid_amount' => 999999,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    $date = $currentTime->toDateString();

    $this->actingAs($user)->post("/clients/{$customer->id}/paiements", [
        'sales_order_id' => $creditOrder->id,
        'amount' => 4000,
        'payment_method' => 'mobile_money',
        'paid_at' => $date,
    ])->assertRedirect();

    $this->travelTo($currentTime->copy()->setTime(22, 1));
    $this->actingAs($user)->get("/caisse/clotures?date={$date}")
        ->assertOk()
        ->assertSee('data-modal-title="Clôturer la caisse"', false)
        ->assertSee('name="counted[cash]"', false)
        ->assertSee('Saisir les montants comptés');

    $response = $this->actingAs($user)->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 19500, 'mobile_money' => 4500, 'card' => 0],
        'note' => 'Écart de fond de caisse vérifié.',
    ]);

    $response->assertRedirect('/caisse');
    expect(CreditPayment::query()->where('sales_order_id', $creditOrder->id)->value('payment_method'))->toBe('mobile_money');
    $closing = CashClosing::query()->where('store_id', $store->id)->firstOrFail();
    $lines = $closing->lines()->get()->keyBy('payment_method');
    expect($lines)->toHaveCount(3)
        ->and($lines['cash']->expected_amount)->toBe(20000)
        ->and($lines['cash']->variance_amount)->toBe(-500)
        ->and($lines['mobile_money']->expected_amount)->toBe(4000)
        ->and($lines['mobile_money']->variance_amount)->toBe(500)
        ->and($lines['card']->variance_amount)->toBe(0);

    $this->actingAs($user)->get("/caisse/clotures?date={$date}")
        ->assertOk()
        ->assertSee('Écart de fond de caisse vérifié.')
        ->assertSee('Clôture enregistrée par');
});

test('merchant cannot overwrite an existing daily cash closing', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $closing = CashClosing::factory()->create([
        'store_id' => $store->id,
        'closed_by' => $user->id,
        'closed_on' => today()->toDateString(),
    ]);
    CashClosingLine::factory()->create([
        'cash_closing_id' => $closing->id,
        'payment_method' => 'cash',
        'expected_amount' => 10000,
        'counted_amount' => 10000,
        'variance_amount' => 0,
    ]);

    $this->actingAs($user)->post('/caisse/clotures', [
        'closed_on' => today()->toDateString(),
        'counted' => ['cash' => 1, 'mobile_money' => 0, 'card' => 0],
    ])->assertSessionHasErrors('closed_on');

    expect($closing->lines()->where('payment_method', 'cash')->value('counted_amount'))->toBe(10000)
        ->and($closing->lines()->count())->toBe(1);
});

test('merchant can download a PDF report for their cash closing only', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $closedOn = now()->toDateString();
    $closing = CashClosing::factory()->create([
        'store_id' => $store->id,
        'closed_by' => $user->id,
        'closed_on' => $closedOn,
    ]);
    CashClosingLine::factory()->create([
        'cash_closing_id' => $closing->id,
        'payment_method' => 'cash',
        'expected_amount' => 12000,
        'refund_amount' => 2000,
        'counted_amount' => 10000,
        'variance_amount' => 0,
    ]);

    $this->actingAs($user)
        ->get(route('pos.closings.show', ['date' => $closedOn]))
        ->assertOk()
        ->assertSee(route('pos.closings.pdf', $closing))
        ->assertSee('Télécharger le rapport PDF');
    $response = $this->get(route('pos.closings.pdf', $closing));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', "attachment; filename=cloture-caisse-{$closedOn}.pdf");
    expect(substr($response->getContent(), 0, 5))->toBe('%PDF-');

    $otherStoreClosing = CashClosing::factory()->create();
    $this->get(route('pos.closings.pdf', $otherStoreClosing))->assertNotFound();
});

test('cash closing deducts cash refunds from the expected cash balance', function () {
    $currentTime = now('Africa/Dakar');
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 2, 'unit_price' => 10000]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'payment_method' => 'cash',
        'total_amount' => 10000,
        'paid_amount' => 10000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    $item = SalesOrderItem::query()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'original_unit_price' => 10000,
        'unit_price' => 10000,
        'unit_cost' => 6000,
        'line_total' => 10000,
    ]);

    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Remboursement du jour',
        'items' => [['sales_order_item_id' => $item->id, 'quantity' => 1]],
    ])->assertRedirect();

    $date = $currentTime->toDateString();
    $this->travelTo($currentTime->copy()->setTime(22, 1));
    $this->actingAs($user)->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 0, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $closing = CashClosing::query()->where('store_id', $store->id)->firstOrFail();
    $cashLine = $closing->lines()->where('payment_method', 'cash')->firstOrFail();
    expect($cashLine->expected_amount)->toBe(10000)
        ->and($cashLine->refund_amount)->toBe(10000)
        ->and($cashLine->variance_amount)->toBe(0);
});

test('cash closing includes b2b invoice receipts and courier settlements by date and payment method', function () {
    $currentTime = now('Africa/Dakar');
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $invoice = B2bDocument::query()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'number' => 'INV-'.fake()->unique()->numerify('######'),
        'type' => 'invoice',
        'status' => 'partially_paid',
        'issued_at' => $currentTime->toDateString(),
        'total_amount' => 15000,
        'paid_amount' => 5000,
    ]);
    B2bPayment::query()->create([
        'b2b_document_id' => $invoice->id,
        'recorded_by' => $user->id,
        'amount' => 5000,
        'payment_method' => 'cash',
        'paid_at' => $currentTime->toDateString(),
    ]);
    B2bPayment::query()->create([
        'b2b_document_id' => $invoice->id,
        'recorded_by' => $user->id,
        'amount' => 3000,
        'payment_method' => 'mobile_money',
        'paid_at' => $currentTime->copy()->subDay()->toDateString(),
    ]);
    $courier = Courier::query()->create(['store_id' => $store->id, 'name' => 'Livreur clôture']);
    DeliverySettlement::query()->create([
        'store_id' => $store->id,
        'courier_id' => $courier->id,
        'amount' => 7000,
        'payment_method' => 'mobile_money',
        'settled_at' => $currentTime->toDateString(),
    ]);
    DeliverySettlement::query()->create([
        'store_id' => $store->id,
        'courier_id' => $courier->id,
        'amount' => 99000,
        'payment_method' => 'unknown',
        'settled_at' => $currentTime->toDateString(),
    ]);

    $date = $currentTime->toDateString();
    $this->travelTo($currentTime->copy()->setTime(22, 1));
    $this->actingAs($user)->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 5000, 'mobile_money' => 7000, 'card' => 0],
    ])->assertRedirect('/caisse');

    $closing = CashClosing::query()->where('store_id', $store->id)->firstOrFail();
    $lines = $closing->lines()->get()->keyBy('payment_method');
    expect($lines['cash']->expected_amount)->toBe(5000)
        ->and($lines['cash']->variance_amount)->toBe(0)
        ->and($lines['mobile_money']->expected_amount)->toBe(7000)
        ->and($lines['mobile_money']->variance_amount)->toBe(0)
        ->and($lines['card']->expected_amount)->toBe(0);
});

test('cashier must close at 22 even without movements and can continue the next day', function () {
    $currentTime = now('Africa/Dakar');
    $date = $currentTime->toDateString();
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 2]);
    $this->actingAs($user);

    $this->get('/caisse')->assertOk();
    $this->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 0, 'mobile_money' => 0, 'card' => 0],
    ])->assertSessionHasErrors('closed_on');

    $this->travelTo($currentTime->copy()->setTime(22, 0));
    $closingUrl = route('pos.closings.show', ['date' => $date]);
    $this->get('/caisse')->assertRedirect($closingUrl);
    $this->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 0, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $closing = CashClosing::query()->where('store_id', $store->id)->firstOrFail();
    $lines = $closing->lines()->get();
    expect($lines)->toHaveCount(3)
        ->and($lines->sum('expected_amount'))->toBe(0)
        ->and($lines->sum('counted_amount'))->toBe(0);

    $this->get('/caisse')->assertOk();

    $this->travelTo($currentTime->copy()->addDay()->setTime(0, 1));
    $this->get('/caisse')->assertOk();
    $this->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertRedirect('/caisse');

    expect($product->fresh()->stock_quantity)->toBe(1);
});

test('cash register reopens after closing and carries the counted cash into the next closing', function () {
    $currentTime = now('Africa/Dakar');
    $date = $currentTime->toDateString();
    $nextDate = $currentTime->copy()->addDay()->toDateString();
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 2,
        'purchase_price' => 1000,
        'unit_price' => 4000,
    ]);
    $this->actingAs($user);

    $this->travelTo($currentTime->copy()->setTime(22, 1));
    $this->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 5000, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $this->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertRedirect('/caisse');

    $this->travelTo($currentTime->copy()->addDay()->setTime(21, 59));
    $this->get(route('pos.closings.show', ['date' => $nextDate]))
        ->assertOk()
        ->assertViewHas('openingCashAmount', 5000)
        ->assertSee('9 000 F CFA');

    $this->travelTo($currentTime->copy()->addDay()->setTime(22, 1));
    $this->post('/caisse/clotures', [
        'closed_on' => $nextDate,
        'counted' => ['cash' => 9000, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $nextClosing = CashClosing::query()
        ->where('store_id', $store->id)
        ->whereDate('closed_on', $nextDate)
        ->firstOrFail();
    $cashLine = $nextClosing->lines()->where('payment_method', 'cash')->firstOrFail();

    expect($cashLine->expected_amount)->toBe(4000)
        ->and($cashLine->opening_amount)->toBe(5000)
        ->and($cashLine->counted_amount)->toBe(9000)
        ->and($cashLine->variance_amount)->toBe(0);

    $this->get(route('pos.closings.show', ['date' => $nextDate]))
        ->assertOk()
        ->assertSee('9 000 F CFA');
    $this->get('/caisse')->assertOk();
});

test('cash received after closing is reconciled in the next cash session', function () {
    $currentTime = now('Africa/Dakar');
    $date = $currentTime->toDateString();
    $nextDate = $currentTime->copy()->addDay()->toDateString();
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $creditOrder = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'payment_method' => 'credit',
        'status' => 'pending',
        'total_amount' => 1000,
        'paid_amount' => 0,
        'paid_at' => null,
    ]);
    $this->actingAs($user);

    $this->travelTo($currentTime->copy()->setTime(22, 1));
    $this->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 2000, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $this->travelTo($currentTime->copy()->setTime(22, 5));
    $this->post("/clients/{$customer->id}/paiements", [
        'sales_order_id' => $creditOrder->id,
        'amount' => 1000,
        'payment_method' => 'cash',
        'paid_at' => $date,
    ])->assertRedirect();

    $this->travelTo($currentTime->copy()->addDay()->setTime(22, 1));
    $this->post('/caisse/clotures', [
        'closed_on' => $nextDate,
        'counted' => ['cash' => 3000, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    $nextClosing = CashClosing::query()
        ->where('store_id', $store->id)
        ->whereDate('closed_on', $nextDate)
        ->firstOrFail();
    $cashLine = $nextClosing->lines()->where('payment_method', 'cash')->firstOrFail();

    expect($cashLine->expected_amount)->toBe(1000)
        ->and($cashLine->opening_amount)->toBe(2000)
        ->and($cashLine->variance_amount)->toBe(0);
});

test('cash closing cutoff follows the store timezone', function () {
    $currentTime = now('UTC')->copy()->setTime(8, 0);
    $this->travelTo($currentTime);
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'timezone' => 'Pacific/Kiritimati',
    ]);
    $localDate = $currentTime->copy()->setTimezone($store->timezone)->toDateString();

    $this->actingAs($user)->get('/caisse')
        ->assertRedirect(route('pos.closings.show', ['date' => $localDate]));
});

test('cash closing page does not display the raw timezone identifier', function () {
    $currentTime = now('Pacific/Kiritimati')->copy()->setTime(22, 0);
    $this->travelTo($currentTime);
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'timezone' => 'Pacific/Kiritimati',
    ]);
    $date = $currentTime->toDateString();

    $this->actingAs($user)->get(route('pos.closings.show', ['date' => $date]))
        ->assertOk()
        ->assertDontSee('Pacific/Kiritimati');
});

test('online payments after 22 are included in the next cash closing period', function () {
    $currentTime = now('Africa/Dakar');
    $date = $currentTime->toDateString();
    $nextDate = $currentTime->copy()->addDay()->toDateString();
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'source' => 'ecommerce',
        'payment_method' => 'cash',
        'status' => 'paid',
        'total_amount' => 5000,
        'paid_amount' => 5000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);

    $this->travelTo($currentTime->copy()->setTime(22, 5));
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'source' => 'ecommerce',
        'payment_method' => 'cash',
        'status' => 'paid',
        'total_amount' => 7000,
        'paid_amount' => 7000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    $this->actingAs($user)->post('/caisse/clotures', [
        'closed_on' => $date,
        'counted' => ['cash' => 5000, 'mobile_money' => 0, 'card' => 0],
    ])->assertRedirect('/caisse');

    expect(CashClosing::query()->where('store_id', $store->id)->firstOrFail()
        ->lines()->where('payment_method', 'cash')->value('expected_amount'))->toBe(5000);

    $this->travelTo($currentTime->copy()->addDay()->setTime(9, 0));
    $this->actingAs($user)->get(route('pos.closings.show', ['date' => $nextDate]))
        ->assertOk()
        ->assertViewHas('expectedAmounts', fn (array $amounts): bool => $amounts['cash'] === 7000);
});

test('cash cutoff blocks payment flows but still allows fulfillment status updates', function () {
    $currentTime = now('Africa/Dakar');
    $date = $currentTime->toDateString();
    $this->travelTo($currentTime->copy()->setTime(21, 59));
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $creditOrder = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'payment_method' => 'credit',
        'status' => 'pending',
        'total_amount' => 10000,
        'paid_amount' => 0,
    ]);
    $cashOrder = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'payment_method' => 'cash',
        'status' => 'pending',
        'total_amount' => 10000,
        'paid_amount' => 0,
    ]);
    $invoice = B2bDocument::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'type' => 'invoice',
        'status' => 'sent',
        'total_amount' => 10000,
        'paid_amount' => 0,
    ]);
    $courier = Courier::query()->create(['store_id' => $store->id, 'name' => 'Livreur clôture']);

    $this->travelTo($currentTime->copy()->setTime(22, 0));
    $closingUrl = route('pos.closings.show', ['date' => $date]);
    $this->actingAs($user)->post("/clients/{$customer->id}/paiements", [
        'sales_order_id' => $creditOrder->id,
        'amount' => 1000,
        'paid_at' => $date,
    ])->assertRedirect($closingUrl);
    $this->post("/facturation-b2b/{$invoice->id}/paiements", [
        'amount' => 1000,
        'payment_method' => 'cash',
        'paid_at' => $date,
    ])->assertRedirect($closingUrl);
    $this->post('/livraisons/rapprochements', [
        'courier_id' => $courier->id,
        'amount' => 1000,
        'payment_method' => 'cash',
        'settled_at' => $date,
    ])->assertRedirect($closingUrl);

    $this->put(route('pos.orders.status', $cashOrder), [
        'status' => 'paid',
        'fulfillment_status' => 'pending',
    ])->assertRedirect($closingUrl);
    $this->put(route('pos.orders.status', $cashOrder), [
        'status' => 'pending',
        'fulfillment_status' => 'delivered',
    ])->assertRedirect();

    expect(CreditPayment::query()->where('sales_order_id', $creditOrder->id)->exists())->toBeFalse()
        ->and(B2bPayment::query()->where('b2b_document_id', $invoice->id)->exists())->toBeFalse()
        ->and(DeliverySettlement::query()->where('store_id', $store->id)->exists())->toBeFalse()
        ->and($cashOrder->fresh()->status)->toBe('pending')
        ->and($cashOrder->fresh()->paid_amount)->toBe(0)
        ->and($cashOrder->fresh()->fulfillment_status)->toBe('delivered');
});

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
