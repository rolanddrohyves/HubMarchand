<?php

use App\Models\B2bDocument;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;

test('global search returns matching products, customers, sales and billing documents for the current store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Café Samba',
        'sku' => 'SAMBA-001',
    ]);
    $customer = Customer::factory()->create([
        'store_id' => $store->id,
        'name' => 'Client Samba',
        'email' => 'samba@example.com',
    ]);
    $order = SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-SAMBA-001',
        'customer_id' => $customer->id,
        'customer_name' => null,
    ]);
    $document = B2bDocument::factory()->forStore($store)->create([
        'customer_id' => $customer->id,
        'number' => 'FAC-SAMBA-001',
    ]);
    $otherStore = Store::factory()->create();
    $otherCustomer = Customer::factory()->create([
        'store_id' => $otherStore->id,
        'name' => 'Client Samba privé',
    ]);
    Product::factory()->create([
        'store_id' => $otherStore->id,
        'name' => 'Café Samba privé',
    ]);
    SalesOrder::factory()->create([
        'store_id' => $otherStore->id,
        'customer_id' => $otherCustomer->id,
        'reference' => 'CMD-SAMBA-PRIVE',
        'customer_name' => null,
    ]);
    B2bDocument::factory()->forStore($otherStore)->create([
        'customer_id' => $otherCustomer->id,
        'number' => 'FAC-SAMBA-PRIVE',
    ]);

    $this->actingAs($user)
        ->get(route('search.index', ['q' => 'Samba']))
        ->assertOk()
        ->assertSee('Résultats de recherche')
        ->assertSee($store->name)
        ->assertSee('Café Samba')
        ->assertSee('Client Samba')
        ->assertSee('Vente CMD-SAMBA-001')
        ->assertSee('Facture FAC-SAMBA-001')
        ->assertSee(route('inventory.products.show', $product), false)
        ->assertSee(route('customers.show', $customer), false)
        ->assertSee(route('pos.orders.show', $order), false)
        ->assertSee(route('billing.show', $document), false)
        ->assertDontSee('Café Samba privé')
        ->assertDontSee('Client Samba privé')
        ->assertDontSee('CMD-SAMBA-PRIVE')
        ->assertDontSee('FAC-SAMBA-PRIVE');
});

test('global search only returns modules available to the employee role', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $cashier = User::factory()->create([
        'store_id' => $store->id,
        'role' => 'cashier',
    ]);
    Product::factory()->create(['store_id' => $store->id, 'name' => 'Recherche spéciale produit']);
    Customer::factory()->create(['store_id' => $store->id, 'name' => 'Recherche spéciale client']);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-RECHERCHE-001',
        'customer_name' => 'Recherche spéciale client',
    ]);

    $this->actingAs($cashier)
        ->get(route('search.index', ['q' => 'Recherche']))
        ->assertOk()
        ->assertSee('Ventes')
        ->assertDontSee('<h2 class="text-sm font-bold text-slate-900">Produits</h2>', false)
        ->assertDontSee('<h2 class="text-sm font-bold text-slate-900">Clients</h2>', false);
});

test('global search requires a query', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('search.index'))
        ->assertSessionHasErrors('q');
});

test('global search limits the query length', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('search.index', ['q' => str_repeat('a', 101)]))
        ->assertSessionHasErrors('q');
});

test('global search requires an authenticated merchant', function () {
    $this->get(route('search.index', ['q' => 'Samba']))
        ->assertRedirect(route('login'));
});

test('global search escapes user-provided result content', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    Customer::factory()->create([
        'store_id' => $store->id,
        'name' => 'Samba <script>alert(1)</script>',
    ]);

    $this->actingAs($user)
        ->get(route('search.index', ['q' => 'Samba']))
        ->assertOk()
        ->assertSee('Samba &lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>', false);
});
