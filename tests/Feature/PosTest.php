<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->travelTo(now('Africa/Dakar')->setTime(21, 0));
});

test('authenticated user can open the register and order list', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 10]);
    $outOfStock = Product::factory()->create(['store_id' => $store->id, 'name' => 'Produit en rupture', 'stock_quantity' => 0]);

    $response = $this->actingAs($user)->get('/caisse');

    $response->assertOk()
        ->assertSee('Point de vente')
        ->assertSee('Commandes')
        ->assertSee('Produit en rupture')
        ->assertSee('data-stock="0"', false)
        ->assertSee('name="items[__INDEX__][unit_price]"', false)
        ->assertSee('name="items[__INDEX__][discount_type]"', false)
        ->assertSee('name="discount_type"', false)
        ->assertSee('id="product-search"', false);
});

test('pos sale decreases stock and records a paid order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 10,
        'purchase_price' => 4000,
        'unit_price' => 7000,
    ]);

    $response = $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'customer_name' => 'Client comptoir',
        'items' => [['product_id' => $product->id, 'quantity' => 3]],
    ]);

    $response->assertRedirect('/caisse');
    expect($product->fresh()->stock_quantity)->toBe(7);
    $this->assertDatabaseHas('sales_orders', [
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 21000,
        'cost_amount' => 12000,
        'source' => 'pos',
    ]);
    $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'exit', 'quantity' => 3, 'stock_after' => 7]);
});

test('cashier saves negotiated prices and item and order discounts in the payable total', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $shirt = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 10,
        'purchase_price' => 9000,
        'unit_price' => 10000,
    ]);
    $cap = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 5,
        'purchase_price' => 5000,
        'unit_price' => 6000,
    ]);

    $response = $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [
            [
                'product_id' => $shirt->id,
                'quantity' => 2,
                'unit_price' => 8000,
                'discount_type' => 'percentage',
                'discount_value' => 10,
            ],
            [
                'product_id' => $cap->id,
                'quantity' => 1,
                'unit_price' => 6000,
                'discount_type' => 'fixed',
                'discount_value' => 500,
            ],
        ],
        'discount_type' => 'percentage',
        'discount_value' => 5,
    ]);

    $response->assertRedirect('/caisse');
    $order = SalesOrder::query()->where('store_id', $store->id)->firstOrFail();
    $items = $order->items()->orderBy('id')->get();

    expect($order->subtotal_amount)->toBe(19900)
        ->and($order->discount_type)->toBe('percentage')
        ->and((float) $order->discount_value)->toBe(5.0)
        ->and($order->discount_amount)->toBe(995)
        ->and($order->total_amount)->toBe(18905)
        ->and($order->paid_amount)->toBe(18905)
        ->and($order->cost_amount)->toBe(23000)
        ->and($items[0]->original_unit_price)->toBe(8000)
        ->and($items[0]->unit_price)->toBe(7200)
        ->and($items[0]->discount_amount)->toBe(800)
        ->and($items[0]->line_total)->toBe(13680)
        ->and($items[1]->original_unit_price)->toBe(6000)
        ->and($items[1]->discount_amount)->toBe(500)
        ->and($items[1]->line_total)->toBe(5225);

    $this->actingAs($user)->get(route('pos.orders.show', $order))
        ->assertOk()
        ->assertSee('Réduction article')
        ->assertSee('Réduction sur la commande')
        ->assertSee('18 905');
});

test('printable sales slip shows the store logo first and falls back to the application logo', function () {
    $user = User::factory()->create();
    $systemSettings = SystemSetting::current();
    $systemSettings->update(['logo_path' => 'system/application-logo.svg']);
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'name' => 'Boutique Baobab',
        'logo_path' => null,
        'address' => 'Adresse à ne pas imprimer',
        'phone' => '771234567',
        'email' => 'boutique@example.com',
        'tax_id' => 'TAX-SECRET',
    ]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id]);

    $this->actingAs($user)->get(route('pos.orders.show', $order))
        ->assertOk()
        ->assertSeeInOrder([
            'storage/system/application-logo.svg',
            'Logo HubMarchand',
            'Boutique Baobab',
        ])
        ->assertSee('Bordereau de vente')
        ->assertDontSee('Adresse à ne pas imprimer')
        ->assertDontSee('771234567')
        ->assertDontSee('boutique@example.com')
        ->assertDontSee('TAX-SECRET');

    $store->update(['logo_path' => 'stores/boutique-logo.svg']);
    $storeOrder = SalesOrder::factory()->create(['store_id' => $store->id]);

    $this->actingAs($user)->get(route('pos.orders.show', $storeOrder))
        ->assertOk()
        ->assertSeeInOrder([
            'storage/stores/boutique-logo.svg',
            'Logo de Boutique Baobab',
            'Boutique Baobab',
        ])
        ->assertDontSee('storage/system/application-logo.svg');
});

test('cashier can download a branded PDF sales slip without exposing another store order', function () {
    Storage::fake('public');
    Storage::disk('public')->put(
        'stores/boutique-logo.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l3sAAAAASUVORK5CYII='),
    );
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'name' => 'Boutique PDF',
        'logo_path' => 'stores/boutique-logo.png',
        'address' => 'Adresse privée',
    ]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id, 'reference' => 'CMD-PDF-20261208']);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Produit PDF']);
    $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 2,
        'original_unit_price' => 12500,
        'unit_price' => 12500,
        'discount_type' => 'none',
        'discount_value' => 0,
        'discount_amount' => 0,
        'unit_cost' => 8000,
        'line_total' => 25000,
    ]);

    $response = $this->actingAs($user)->get(route('pos.orders.pdf', $order));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'attachment; filename=CMD-PDF-20261208-bordereau.pdf');
    expect(substr($response->getContent(), 0, 5))->toBe('%PDF-');

    $otherStore = Store::factory()->create();
    $otherOrder = SalesOrder::factory()->create(['store_id' => $otherStore->id]);
    $this->actingAs($user)->get(route('pos.orders.pdf', $otherOrder))->assertNotFound();
});

test('order tracking shows partial payments and every pickup or delivery stage', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'payment_method' => 'credit',
        'status' => 'pending',
        'fulfillment_status' => 'in_transit',
        'total_amount' => 10000,
        'paid_amount' => 3000,
    ]);

    $this->actingAs($user)->get(route('pos.orders.show', $order))
        ->assertSee('Suivi de la commande')
        ->assertSee('Partiellement payée')
        ->assertSee('3 000 F CFA')
        ->assertSee('7 000 F CFA')
        ->assertSee('30 % du montant net réglé')
        ->assertSee('En cours de livraison')
        ->assertSee(route('customers.show', $customer))
        ->assertSee('name="status" value="pending"', false)
        ->assertDontSee('id="order-status"', false)
        ->assertSee('Retirée / prise en charge')
        ->assertSee('Échec de livraison')
        ->assertSee('Retournée à la boutique');

    $this->actingAs($user)->put(route('pos.orders.status', $order), [
        'status' => 'pending',
        'fulfillment_status' => 'failed',
        'delivery_person' => 'Moussa',
        'delivery_zone' => 'Dakar Plateau',
        'delivery_address' => 'Rue 10',
    ])->assertRedirect();

    expect($order->fresh()->paid_amount)->toBe(3000)
        ->and($order->fresh()->outstandingAmount())->toBe(7000)
        ->and($order->fresh()->fulfillment_status)->toBe('failed');
});

test('cashier applies a fixed discount to the full order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 2,
        'unit_price' => 5000,
    ]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]],
        'discount_type' => 'fixed',
        'discount_value' => 1500,
    ])->assertRedirect('/caisse');

    $order = SalesOrder::query()->where('store_id', $store->id)->firstOrFail();
    expect($order->total_amount)->toBe(3500)
        ->and($order->discount_amount)->toBe(1500)
        ->and($order->items()->firstOrFail()->line_total)->toBe(3500);
});

test('cashier rejects a fixed item discount greater than its negotiated price', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'discount_type' => 'fixed',
            'discount_value' => 1001,
        ]],
    ])->assertSessionHasErrors([
        'items.0.discount_value' => 'La réduction ne peut pas dépasser le montant concerné.',
    ]);

    expect($product->fresh()->stock_quantity)->toBe(3)
        ->and(SalesOrder::query()->where('store_id', $store->id)->exists())->toBeFalse();
});

test('cashier rejects an order discount greater than the discounted subtotal', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3, 'unit_price' => 5000]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]],
        'discount_type' => 'fixed',
        'discount_value' => 5001,
    ])->assertSessionHasErrors([
        'discount_value' => 'La réduction ne peut pas dépasser le montant concerné.',
    ]);

    expect($product->fresh()->stock_quantity)->toBe(3)
        ->and(SalesOrder::query()->where('store_id', $store->id)->exists())->toBeFalse();
});

test('cashier rejects percentage discounts above one hundred percent', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]],
        'discount_type' => 'percentage',
        'discount_value' => 100.01,
    ])->assertSessionHasErrors([
        'discount_value' => 'Une réduction en pourcentage ne peut pas dépasser 100 %.',
    ]);

    expect($product->fresh()->stock_quantity)->toBe(3)
        ->and(SalesOrder::query()->where('store_id', $store->id)->exists())->toBeFalse();
});

test('cashier requires fixed discounts to use whole F CFA amounts', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [[
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1000,
            'discount_type' => 'fixed',
            'discount_value' => 100.5,
        ]],
    ])->assertSessionHasErrors([
        'items.0.discount_value' => 'Une réduction en montant doit être un nombre entier de F CFA.',
    ]);

    expect($product->fresh()->stock_quantity)->toBe(3)
        ->and(SalesOrder::query()->where('store_id', $store->id)->exists())->toBeFalse();
});

test('pos refuses a quantity greater than available stock', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 2]);

    $response = $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [['product_id' => $product->id, 'quantity' => 3]],
    ]);

    $response->assertStatus(422);
    expect($product->fresh()->stock_quantity)->toBe(2);
    expect(SalesOrder::count())->toBe(0);
});

test('pos rolls back a kit sale when a component has insufficient stock', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $component = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 1]);
    $kit = Product::factory()->create([
        'store_id' => $store->id,
        'product_type' => 'bundle',
        'stock_quantity' => 0,
    ]);
    $kit->components()->attach($component->id, ['quantity' => 2]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'items' => [['product_id' => $kit->id, 'quantity' => 1]],
    ])->assertStatus(422);

    expect($component->fresh()->stock_quantity)->toBe(1)
        ->and(SalesOrder::query()->count())->toBe(0)
        ->and($component->movements()->count())->toBe(0);
});

test('pos sale consumes kit components and returns restore the sold recipe', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $shirt = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'T-shirt',
        'stock_quantity' => 10,
        'purchase_price' => 1000,
    ]);
    $replacement = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Casquette',
        'stock_quantity' => 7,
        'purchase_price' => 500,
    ]);
    $kit = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Ensemble',
        'product_type' => 'bundle',
        'stock_quantity' => 0,
        'purchase_price' => 0,
        'unit_price' => 5000,
    ]);
    $kit->components()->attach($shirt->id, ['quantity' => 2]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'paid',
        'payment_method' => 'cash',
        'items' => [['product_id' => $kit->id, 'quantity' => 1]],
    ])->assertRedirect('/caisse');

    $order = SalesOrder::query()->where('store_id', $store->id)->latest('id')->firstOrFail();
    expect($shirt->fresh()->stock_quantity)->toBe(8)
        ->and($replacement->fresh()->stock_quantity)->toBe(7)
        ->and($order->cost_amount)->toBe(2000)
        ->and($kit->fresh()->availableStock())->toBe(4);
    $this->assertDatabaseHas('sales_order_item_components', [
        'sales_order_item_id' => $order->items()->firstOrFail()->id,
        'product_id' => $shirt->id,
        'quantity_per_bundle' => 2,
        'unit_cost' => 1000,
    ]);

    $kit->components()->sync([$replacement->id => ['quantity' => 1]]);
    $this->actingAs($user)->post("/caisse/commandes/{$order->id}/retours", [
        'reason' => 'Retour du kit',
        'items' => [['sales_order_item_id' => $order->items()->firstOrFail()->id, 'quantity' => 1]],
    ])->assertRedirect();

    expect($shirt->fresh()->stock_quantity)->toBe(10)
        ->and($replacement->fresh()->stock_quantity)->toBe(7)
        ->and($kit->fresh()->availableStock())->toBe(7);
});

test('cancelling an unpaid kit order restores its components only once', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $component = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 8]);
    $kit = Product::factory()->create([
        'store_id' => $store->id,
        'product_type' => 'bundle',
        'stock_quantity' => 0,
    ]);
    $kit->components()->attach($component->id, ['quantity' => 2]);

    $this->actingAs($user)->post('/caisse/commandes', [
        'source' => 'pos',
        'payment_status' => 'pending',
        'payment_method' => 'cash',
        'items' => [['product_id' => $kit->id, 'quantity' => 2]],
    ])->assertRedirect('/caisse');

    $order = SalesOrder::query()->where('store_id', $store->id)->latest('id')->firstOrFail();
    expect($component->fresh()->stock_quantity)->toBe(4);

    $payload = ['status' => 'cancelled', 'fulfillment_status' => 'pending'];
    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", $payload)->assertRedirect();
    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", $payload)->assertRedirect();

    expect($component->fresh()->stock_quantity)->toBe(8)
        ->and($component->movements()->where('type', 'entry')->sum('quantity'))->toBe(4);
});

test('user can update fulfillment and delivery details', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id, 'status' => 'paid', 'fulfillment_status' => 'pending']);

    $response = $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", [
        'status' => 'paid',
        'fulfillment_status' => 'ready',
        'delivery_person' => 'Moussa',
        'delivery_zone' => 'Dakar Plateau',
        'delivery_address' => 'Rue 10',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('sales_orders', ['id' => $order->id, 'fulfillment_status' => 'ready', 'delivery_person' => 'Moussa', 'delivery_zone' => 'Dakar Plateau']);
});

test('marking an order paid records its collected amount and prevents reverting it', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'pending',
        'payment_method' => 'cash',
        'total_amount' => 12500,
        'paid_amount' => 0,
    ]);

    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", [
        'status' => 'paid',
        'fulfillment_status' => 'preparing',
    ])->assertRedirect();

    expect($order->fresh()->paid_amount)->toBe(12500);

    $this->actingAs($user)->put("/caisse/commandes/{$order->id}/statut", [
        'status' => 'pending',
        'fulfillment_status' => 'preparing',
    ])->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->paid_amount)->toBe(12500);
});
