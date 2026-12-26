<?php

use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

test('analytics dashboard calculates KPIs and product performance for a selected period', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Produit rentable',
        'purchase_price' => 4000,
        'unit_price' => 7000,
        'stock_quantity' => 4,
        'minimum_stock' => 5,
    ]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'source' => 'ecommerce',
        'payment_method' => 'mobile_money',
        'total_amount' => 13000,
        'cost_amount' => 8000,
        'returned_amount' => 6500,
        'ordered_at' => now(),
    ]);
    $item = SalesOrderItem::query()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'original_unit_price' => 8000,
        'unit_price' => 7000,
        'discount_type' => 'fixed',
        'discount_value' => 1000,
        'discount_amount' => 1000,
        'unit_cost' => 4000,
        'line_total' => 13000,
    ]);
    $return = SalesReturn::factory()->create([
        'store_id' => $store->id,
        'sales_order_id' => $order->id,
        'processed_by' => $user->id,
        'total_amount' => 6500,
        'cash_refund_amount' => 6500,
    ]);
    $return->items()->create([
        'sales_order_item_id' => $item->id,
        'product_name' => $product->name,
        'quantity' => 1,
        'unit_price' => 7000,
        'unit_cost' => 4000,
        'line_total' => 6500,
    ]);
    Expense::factory()->create(['store_id' => $store->id, 'amount' => 1000, 'spent_at' => today()]);

    $response = $this->actingAs($user)->get('/analytique?period=day');

    $response->assertOk()
        ->assertSee('6 500 F CFA')
        ->assertSee('1 unité(s)')
        ->assertSee('Marge nette')
        ->assertSee('Produit rentable')
        ->assertSee('Mobile Money')
        ->assertSee('Unités en stock')
        ->assertSee('16 000')
        ->assertSee('Produits au stock minimum ou en dessous : 1')
        ->assertSee('Explorer les rapports')
        ->assertSee('Troc')
        ->assertSee(route('analytics.reports.show', ['report' => 'sales', 'period' => 'day']));
});

test('analytics changes its chart granularity for the selected period', function (string $period, string $granularity) {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get("/analytique?period={$period}")
        ->assertOk()
        ->assertSee($granularity);
})->with([
    'day is hourly' => ['day', 'Par heure'],
    'week is daily' => ['week', 'Par jour'],
    'month is daily' => ['month', 'Par jour'],
    'year is monthly' => ['year', 'Par mois'],
]);

test('analytics compares current sales with the previous matching period', function () {
    $this->travelTo(now('UTC')->setDate(2026, 12, 9)->setTime(12, 0));
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'timezone' => 'UTC',
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 10000,
        'returned_amount' => 0,
        'ordered_at' => now()->subDay(),
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 15000,
        'returned_amount' => 0,
        'ordered_at' => now(),
    ]);

    $this->actingAs($user)->get('/analytique?period=day')
        ->assertOk()
        ->assertSee('+50,0 % vs période précédente');
});

test('analytics counts variant stock without double-counting the parent product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $productWithVariants = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 80,
        'minimum_stock' => 4,
        'purchase_price' => 100,
    ]);
    $productWithVariants->variants()->createMany([
        ['size' => 'S', 'stock_quantity' => 2],
        ['size' => 'M', 'stock_quantity' => 3],
    ]);
    Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 0,
        'minimum_stock' => 1,
        'purchase_price' => 200,
    ]);
    $deletedProduct = Product::factory()->create([
        'store_id' => $store->id,
        'purchase_price' => 100,
    ]);
    $deletedProduct->variants()->create([
        'size' => 'L',
        'stock_quantity' => 50,
    ]);
    $deletedProduct->delete();

    $this->actingAs($user)->get('/analytique')
        ->assertOk()
        ->assertViewHas('stockUnits', 5)
        ->assertViewHas('stockValue', 500)
        ->assertViewHas('lowStockCount', 1);
});

test('analytics expense register is isolated by store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $otherStore = Store::factory()->create();
    $otherExpense = Expense::factory()->create(['store_id' => $otherStore->id, 'label' => 'Dépense privée']);

    $response = $this->actingAs($user)->get('/analytique');

    $response->assertOk()->assertDontSee('Dépense privée');

    $this->actingAs($user)->delete("/analytique/depenses/{$otherExpense->id}")->assertNotFound();
});

test('analytics detailed reports render for an empty store', function (string $report, string $title) {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => $report, 'period' => 'month']))
        ->assertOk()
        ->assertSee($title);
})->with([
    'sales report' => ['sales', 'Rapport des ventes'],
    'trade report' => ['trade', 'Rapport du troc'],
    'stock report' => ['stock', 'Rapport du stock'],
    'customers report' => ['customers', 'Rapport des clients'],
    'expenses report' => ['expenses', 'Rapport des dépenses'],
    'profit report' => ['profit', 'Rapport de rentabilité'],
    'payments report' => ['payments', 'Rapport des paiements'],
    'returns report' => ['returns', 'Rapport des retours'],
    'products report' => ['products', 'Rapport des produits'],
]);

test('analytics stock report separates incoming and outgoing movement types', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create(['store_id' => $store->id]);
    StockMovement::factory()->create(['product_id' => $product->id, 'type' => 'entry', 'quantity' => 5]);
    StockMovement::factory()->create(['product_id' => $product->id, 'type' => 'exit', 'quantity' => 3]);
    StockMovement::factory()->create(['product_id' => $product->id, 'type' => 'adjustment', 'quantity' => -1]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'stock', 'period' => 'day']))
        ->assertOk()
        ->assertSee('+5 / −4')
        ->assertSee('-3');
});

test('analytics dashboard separates stock entries from exits', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create(['store_id' => $store->id]);
    StockMovement::factory()->create(['product_id' => $product->id, 'type' => 'entry', 'quantity' => 5]);
    StockMovement::factory()->create(['product_id' => $product->id, 'type' => 'exit', 'quantity' => 3]);

    $this->actingAs($user)
        ->get('/analytique?period=day')
        ->assertOk()
        ->assertSee('+5')
        ->assertSee('−3');
});

test('analytics report custom period filters orders to selected dates', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-DANS-PERIODE',
        'ordered_at' => '2026-12-08 10:00:00',
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-HORS-PERIODE',
        'ordered_at' => '2026-12-07 10:00:00',
    ]);
    $this->actingAs($user);

    $this->get(route('analytics.reports.show', [
        'report' => 'sales',
        'period' => 'custom',
        'from' => '2026-12-08',
        'to' => '2026-12-08',
    ]))
        ->assertOk()
        ->assertSee('CMD-DANS-PERIODE')
        ->assertDontSee('CMD-HORS-PERIODE');
});

test('analytics custom report period requires both dates', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'sales', 'period' => 'custom']))
        ->assertSessionHasErrors([
            'from' => 'La date de début est obligatoire pour une période personnalisée.',
            'to' => 'La date de fin est obligatoire pour une période personnalisée.',
        ]);

    $this->get(route('analytics.reports.show', ['report' => 'sales', 'period' => 'custom']))
        ->assertSessionHasErrors(['from', 'to']);
});

test('analytics sales report excludes other stores orders', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $otherStore = Store::factory()->create();
    SalesOrder::factory()->create(['store_id' => $store->id, 'reference' => 'CMD-MA-BOUTIQUE']);
    SalesOrder::factory()->create(['store_id' => $otherStore->id, 'reference' => 'CMD-AUTRE-BOUTIQUE']);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'sales', 'period' => 'month']))
        ->assertOk()
        ->assertSee('CMD-MA-BOUTIQUE')
        ->assertDontSee('CMD-AUTRE-BOUTIQUE');
});

test('sales report separates barter transactions and displays received articles', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $receivedProduct = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Téléphone reçu',
        'is_trade_item' => true,
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-RAPPORT-TROC',
        'transaction_type' => 'trade',
        'trade_in_name' => 'Téléphone reçu',
        'trade_in_value' => 4000,
        'trade_in_product_id' => $receivedProduct->id,
        'total_amount' => 10000,
        'paid_amount' => 10000,
        'status' => 'paid',
        'ordered_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'sales', 'period' => 'month']))
        ->assertOk()
        ->assertSee('Troc enregistrés')
        ->assertSee('Valeur reçue en troc')
        ->assertSee('CMD-RAPPORT-TROC')
        ->assertSee('Téléphone reçu')
        ->assertSee('4 000 F CFA')
        ->assertSee('Troc');
});

test('trade report summarizes received value and outstanding amount', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $receivedProduct = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Téléphone du client',
        'is_trade_item' => true,
    ]);
    $soldProduct = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Ordinateur cédé',
        'is_trade_item' => true,
    ]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-TROC-DETAIL',
        'transaction_type' => 'trade',
        'trade_in_name' => 'Téléphone du client',
        'trade_in_value' => 4000,
        'trade_in_product_id' => $receivedProduct->id,
        'total_amount' => 10000,
        'paid_amount' => 7000,
        'status' => 'pending',
        'customer_name' => 'Client du troc',
        'ordered_at' => now(),
    ]);
    $order->items()->create([
        'product_id' => $soldProduct->id,
        'quantity' => 1,
        'original_unit_price' => 10000,
        'unit_price' => 10000,
        'discount_type' => 'none',
        'discount_value' => 0,
        'discount_amount' => 0,
        'unit_cost' => 7000,
        'line_total' => 10000,
    ]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'trade', 'period' => 'month']))
        ->assertOk()
        ->assertSee('Échanges enregistrés')
        ->assertSee('Valeur des articles reçus')
        ->assertSee('CMD-TROC-DETAIL')
        ->assertSee('Client du troc')
        ->assertSee('Téléphone du client')
        ->assertSee('Ordinateur cédé × 1')
        ->assertSee('4 000 F CFA')
        ->assertSee('3 000 F CFA')
        ->assertSee('En attente');
});

test('stock report displays trade classification, provenance, and supplier', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Sac reçu',
        'is_trade_item' => true,
        'provenance' => 'Marché central',
    ]);
    $supplier = Supplier::factory()->create([
        'store_id' => $store->id,
        'name' => 'Fournisseur du sac',
    ]);
    $product->suppliers()->attach($supplier);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'stock', 'period' => 'month']))
        ->assertOk()
        ->assertSee('Articles de troc')
        ->assertSee('Article de troc')
        ->assertSee('Marché central')
        ->assertSee('Fournisseur du sac');
});

test('product report displays trade classification, provenance, and supplier', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Vêtement échangé',
        'sku' => 'TROC-VETEMENT-001',
        'category' => 'Mode',
        'is_trade_item' => true,
        'provenance' => 'Échange client',
    ]);
    $supplier = Supplier::factory()->create([
        'store_id' => $store->id,
        'name' => 'Client fournisseur',
    ]);
    $product->suppliers()->attach($supplier);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'ordered_at' => now(),
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 1,
        'original_unit_price' => 6000,
        'unit_price' => 6000,
        'discount_type' => 'none',
        'discount_value' => 0,
        'discount_amount' => 0,
        'unit_cost' => 3000,
        'line_total' => 6000,
    ]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'products', 'period' => 'month']))
        ->assertOk()
        ->assertSee('Vêtement échangé')
        ->assertSee('Article de troc')
        ->assertSee('Échange client')
        ->assertSee('Client fournisseur');
});

test('sales report keeps item counts out of its aggregate query', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-RAPPORT-VENTES',
        'status' => 'paid',
        'total_amount' => 12000,
        'returned_amount' => 2000,
        'paid_amount' => 10000,
        'ordered_at' => now(),
    ]);
    SalesOrderItem::factory()->count(2)->create(['sales_order_id' => $order->id]);
    $aggregateQueries = [];
    DB::listen(function (QueryExecuted $query) use (&$aggregateQueries): void {
        $sql = strtolower($query->sql);
        if (str_contains($sql, 'sum(total_amount)') && str_contains($sql, 'as count')) {
            $aggregateQueries[] = $sql;
        }
    });

    $response = $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'sales', 'period' => 'month']));

    $response->assertOk()
        ->assertSee('CMD-RAPPORT-VENTES')
        ->assertSee('2</td>', false)
        ->assertSee('12 000')
        ->assertSee('2 000')
        ->assertSee('10 000');
    expect($aggregateQueries)->toHaveCount(1)
        ->and($aggregateQueries[0])->not->toContain('sales_order_items');
});

test('analytics profitability report subtracts returns and expenses from margin', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create(['store_id' => $store->id, 'purchase_price' => 2000]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 10000,
        'returned_amount' => 2000,
        'cost_amount' => 4000,
        'ordered_at' => now(),
    ]);
    $item = SalesOrderItem::query()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'original_unit_price' => 5000,
        'unit_price' => 5000,
        'discount_type' => 'none',
        'discount_value' => 0,
        'discount_amount' => 0,
        'unit_cost' => 2000,
        'line_total' => 10000,
    ]);
    $return = SalesReturn::factory()->create([
        'store_id' => $store->id,
        'sales_order_id' => $order->id,
        'processed_by' => $user->id,
        'total_amount' => 2000,
        'cash_refund_amount' => 2000,
        'debt_reduction_amount' => 0,
        'processed_at' => now(),
    ]);
    $return->items()->create([
        'sales_order_item_id' => $item->id,
        'product_name' => $product->name,
        'quantity' => 1,
        'unit_price' => 5000,
        'unit_cost' => 2000,
        'line_total' => 2000,
    ]);
    Expense::factory()->create(['store_id' => $store->id, 'amount' => 1000, 'spent_at' => '2026-12-09']);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'profit', 'period' => 'day']))
        ->assertOk()
        ->assertSee('8 000 F CFA')
        ->assertSee('2 000 F CFA')
        ->assertSee('6 000 F CFA')
        ->assertSee('5 000 F CFA');
});

test('analytics payment report combines order collections and credit repayments', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'status' => 'paid',
        'payment_method' => 'credit',
        'total_amount' => 10000,
        'paid_amount' => 10000,
        'returned_amount' => 1000,
        'ordered_at' => now(),
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'payment_method' => 'cash',
        'total_amount' => 5000,
        'paid_amount' => 5000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'status' => 'paid',
        'payment_method' => 'store_credit',
        'total_amount' => 3000,
        'paid_amount' => 3000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'transaction_type' => 'trade',
        'payment_method' => 'mobile_money',
        'total_amount' => 8000,
        'trade_in_value' => 3000,
        'paid_amount' => 8000,
        'paid_at' => now(),
        'ordered_at' => now(),
    ]);
    CreditPayment::query()->create([
        'sales_order_id' => $order->id,
        'customer_id' => $customer->id,
        'amount' => 2000,
        'payment_method' => 'mobile_money',
        'paid_at' => '2026-12-09',
    ]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'payments', 'period' => 'day']))
        ->assertOk()
        ->assertSee('25 000 F CFA')
        ->assertSee('12 000 F CFA')
        ->assertSee('Valeur reçue en troc')
        ->assertSee('3 000 F CFA')
        ->assertSee('2 000 F CFA')
        ->assertSee('5 000 F CFA')
        ->assertSee($customer->name);
});

test('analytics returns report shows the returned items and refund amounts', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'timezone' => 'UTC']);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Article retourné']);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-RETOUR-DETAIL',
        'ordered_at' => now(),
    ]);
    $item = $order->items()->create([
        'product_id' => $product->id,
        'quantity' => 1,
        'original_unit_price' => 4000,
        'unit_price' => 4000,
        'discount_type' => 'none',
        'discount_value' => 0,
        'discount_amount' => 0,
        'unit_cost' => 2000,
        'line_total' => 4000,
    ]);
    $return = SalesReturn::factory()->create([
        'store_id' => $store->id,
        'sales_order_id' => $order->id,
        'processed_by' => $user->id,
        'reference' => 'RET-DETAIL',
        'total_amount' => 4000,
        'cash_refund_amount' => 3000,
        'debt_reduction_amount' => 1000,
        'credit_issued_amount' => 0,
        'processed_at' => now(),
    ]);
    $return->items()->create([
        'sales_order_item_id' => $item->id,
        'product_name' => $product->name,
        'quantity' => 1,
        'unit_price' => 4000,
        'unit_cost' => 2000,
        'line_total' => 4000,
    ]);

    $this->actingAs($user)
        ->get(route('analytics.reports.show', ['report' => 'returns', 'period' => 'day']))
        ->assertOk()
        ->assertSee('RET-DETAIL')
        ->assertSee('CMD-RETOUR-DETAIL')
        ->assertSee('Article retourné × 1')
        ->assertSee('4 000');
});
