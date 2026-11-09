<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;

test('merchant can configure ecommerce and publish a product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);

    $this->actingAs($user)->put('/ecommerce', [
        'shop_theme' => 'mode',
        'primary_color' => '#112233',
        'subdomain' => 'ma-boutique',
        'web_payment_methods' => ['mobile_money'],
        'cash_on_delivery' => '1',
        'homepage_blocks' => ['banner', 'featured'],
        'shop_tagline' => 'La qualité au meilleur prix',
        'shop_announcement' => 'Livraison offerte cette semaine.',
    ])->assertRedirect();

    $this->actingAs($user)->put("/ecommerce/produits/{$product->id}/publication", ['is_published' => '1'])
        ->assertRedirect();

    expect($store->fresh()->shop_theme)->toBe('mode')
        ->and($store->fresh()->shop_tagline)->toBe('La qualité au meilleur prix')
        ->and($product->fresh()->is_published)->toBeTrue();

    $this->actingAs($user)->get('/ecommerce')
        ->assertOk()
        ->assertSee('Produits publiés')
        ->assertSee('Produits avec stock')
        ->assertSee('Recherche rapide')
        ->assertSee('data-catalog-filter', false)
        ->assertSee($product->name)
        ->assertViewHas('publishedCount', 1)
        ->assertViewHas('availableCount', 1)
        ->assertViewHas('outOfStockCount', 0);
});

test('merchant can assign a web collection and storefront displays it', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'enabled_modules' => null]);
    $product = Product::factory()->create(['store_id' => $store->id, 'is_published' => true, 'web_collection' => 'Nouveautés']);

    $this->get("/boutique/{$store->id}")
        ->assertOk()
        ->assertSee('Nouveautés')
        ->assertSee($product->name)
        ->assertSee('id="visible-product-count"', false);
});

test('storefront category filters only include categories entered on published products', function () {
    $store = Store::factory()->create(['enabled_modules' => null]);
    Product::factory()->create([
        'store_id' => $store->id,
        'is_published' => true,
        'category' => 'Alimentaire',
    ]);
    Product::factory()->create([
        'store_id' => $store->id,
        'is_published' => true,
        'category' => '   ',
    ]);
    Product::factory()->create([
        'store_id' => $store->id,
        'is_published' => false,
        'category' => 'Mode',
    ]);

    $this->get(route('ecommerce.shop', $store))
        ->assertOk()
        ->assertSee('data-category-shortcut="Alimentaire"', false)
        ->assertSee('<option value="Alimentaire">Alimentaire</option>', false)
        ->assertDontSee('data-category-shortcut="   "', false)
        ->assertDontSee('<option value="   ">   </option>', false)
        ->assertDontSee('data-category-shortcut="Mode"', false)
        ->assertDontSee('<option value="Mode">Mode</option>', false);
});

test('public shop only shows published products and checkout updates stock', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'enabled_modules' => null, 'web_payment_methods' => ['mobile_money']]);
    $published = Product::factory()->create([
        'store_id' => $store->id,
        'is_published' => true,
        'stock_quantity' => 5,
        'unit_price' => 2500,
        'brand' => 'Atelier Ivoire',
        'description' => 'Description complète du produit.',
        'custom_attributes' => [['name' => 'Matière', 'value' => 'Coton']],
    ]);
    $published->variants()->create([
        'size' => 'M',
        'color' => 'Bleu',
        'sku' => 'VAR-INTERNE-001',
        'stock_quantity' => 3,
        'price' => 3000,
    ]);
    $hidden = Product::factory()->create(['store_id' => $store->id, 'is_published' => false, 'name' => 'Produit caché']);

    $this->get("/boutique/{$store->id}")
        ->assertOk()
        ->assertSee($published->name)
        ->assertDontSee($hidden->name)
        ->assertSee('Boutique officielle')
        ->assertSee('Découvrez nos produits')
        ->assertSee('Rechercher un produit...')
        ->assertSee('Catégories de produits')
        ->assertSee('Créer un compte')
        ->assertSee('Mon panier')
        ->assertSee('Voir les détails')
        ->assertSee('id="product-details-'.$published->id.'"', false)
        ->assertSee('Description complète du produit.')
        ->assertSee('Atelier Ivoire')
        ->assertSee('Matière')
        ->assertSee('Coton')
        ->assertSee('Variantes proposées')
        ->assertSee('Taille M')
        ->assertSee('Couleur Bleu')
        ->assertDontSee('VAR-INTERNE-001')
        ->assertDontSee('Produit caché');

    $this->post(route('ecommerce.customer.register.store', $store), [
        'name' => 'Client Web',
        'email' => 'client.web@example.com',
        'phone' => '0700000000',
        'address' => 'Abidjan, Cocody',
        'password' => 'client-password-123',
        'password_confirmation' => 'client-password-123',
    ])->assertRedirect(route('ecommerce.customer.account', $store));

    $customer = Customer::query()->where('store_id', $store->id)->where('email', 'client.web@example.com')->firstOrFail();
    expect($customer->password)->not->toBe('client-password-123');
    $this->assertAuthenticatedAs($customer, 'customer');
    $this->get(route('ecommerce.shop', $store))
        ->assertOk()
        ->assertSee('Adresse de livraison');

    $this->post("/boutique/{$store->id}/commander", [
        'items' => json_encode([['product_id' => $published->id, 'quantity' => 2]]),
        'delivery_address' => 'Abidjan, Cocody',
        'payment_method' => 'mobile_money',
    ])->assertRedirect();

    expect($published->fresh()->stock_quantity)->toBe(3);
    $order = SalesOrder::query()->where('store_id', $store->id)->where('customer_id', $customer->id)->firstOrFail();
    $this->assertDatabaseHas('sales_orders', [
        'id' => $order->id,
        'store_id' => $store->id,
        'source' => 'ecommerce',
        'customer_id' => $customer->id,
        'customer_name' => 'Client Web - 0700000000',
    ]);
    $this->get(route('ecommerce.customer.account', $store))
        ->assertOk()
        ->assertSee($order->reference);
});

test('guest checkout requires a customer account and does not create an order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'enabled_modules' => null,
        'web_payment_methods' => ['mobile_money'],
    ]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'is_published' => true,
        'stock_quantity' => 4,
    ]);

    $this->post(route('ecommerce.checkout', $store), [
        'items' => json_encode([['product_id' => $product->id, 'quantity' => 1]]),
        'delivery_address' => 'Abidjan, Cocody',
        'payment_method' => 'mobile_money',
    ])->assertRedirect(route('ecommerce.customer.login', $store));

    $this->assertGuest('customer');
    $this->assertDatabaseMissing('sales_orders', ['store_id' => $store->id, 'source' => 'ecommerce']);
    expect($product->fresh()->stock_quantity)->toBe(4);
});

test('customer accounts are isolated to the storefront where they were created', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id, 'enabled_modules' => null]);
    $otherStore = Store::factory()->create(['enabled_modules' => null]);
    $credentials = [
        'name' => 'Client Boutique',
        'email' => 'client@example.com',
        'phone' => '0700000001',
        'password' => 'customer-password-123',
        'password_confirmation' => 'customer-password-123',
    ];

    $this->post(route('ecommerce.customer.register.store', $store), $credentials)
        ->assertRedirect(route('ecommerce.customer.account', $store));
    $storeCustomer = Customer::query()->where('store_id', $store->id)->firstOrFail();
    $this->post(route('ecommerce.customer.register.store', $store), [
        ...$credentials,
        'phone' => '0700000009',
    ])->assertInvalid(['email']);
    $this->post(route('ecommerce.customer.logout', $store))->assertRedirect();
    $this->assertGuest('customer');
    $this->post(route('ecommerce.customer.login.store', $store), [
        'email' => $credentials['email'],
        'password' => $credentials['password'],
    ])->assertRedirect(route('ecommerce.customer.account', $store));
    $this->assertAuthenticatedAs($storeCustomer, 'customer');
    $this->post(route('ecommerce.customer.logout', $store))->assertRedirect();
    $this->assertGuest('customer');

    $this->post(route('ecommerce.customer.login.store', $otherStore), [
        'email' => $credentials['email'],
        'password' => $credentials['password'],
    ])->assertInvalid(['email']);
    $this->assertGuest('customer');
    $this->get(route('ecommerce.customer.account', $store))
        ->assertRedirect(route('ecommerce.customer.login', $store));

    $otherProduct = Product::factory()->create([
        'store_id' => $otherStore->id,
        'is_published' => true,
        'stock_quantity' => 2,
    ]);
    $this->post(route('ecommerce.checkout', $otherStore), [
        'items' => json_encode([['product_id' => $otherProduct->id, 'quantity' => 1]]),
        'delivery_address' => 'Abidjan, Plateau',
        'payment_method' => 'mobile_money',
    ])->assertRedirect(route('ecommerce.customer.login', $otherStore));
    expect($otherProduct->fresh()->stock_quantity)->toBe(2);

    $otherCredentials = $credentials;
    $otherCredentials['phone'] = '0700000002';
    $otherCredentials['password'] = 'different-password-456';
    $otherCredentials['password_confirmation'] = 'different-password-456';
    $this->post(route('ecommerce.customer.register.store', $otherStore), $otherCredentials)
        ->assertRedirect(route('ecommerce.customer.account', $otherStore));
    $otherCustomer = Customer::query()->where('store_id', $otherStore->id)->firstOrFail();

    expect($otherCustomer->id)->not->toBe($storeCustomer->id);
    $this->assertAuthenticatedAs($otherCustomer, 'customer');
    $this->get(route('ecommerce.customer.account', $store))
        ->assertRedirect(route('ecommerce.customer.login', $store));
});

test('storefront displays and sells kits using component availability', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'enabled_modules' => null,
        'web_payment_methods' => ['mobile_money'],
    ]);
    $component = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 9]);
    $kit = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Pack découverte',
        'product_type' => 'bundle',
        'stock_quantity' => 0,
        'is_published' => true,
    ]);
    $kit->components()->attach($component->id, ['quantity' => 3]);

    $this->get("/boutique/{$store->id}")
        ->assertOk()
        ->assertSee('data-stock="3"', false)
        ->assertSee('Composition du lot')
        ->assertSee($component->name);

    $this->post(route('ecommerce.customer.register.store', $store), [
        'name' => 'Client Pack',
        'email' => 'client.pack@example.com',
        'phone' => '0700000002',
        'password' => 'client-password-789',
        'password_confirmation' => 'client-password-789',
    ])->assertRedirect(route('ecommerce.customer.account', $store));

    $this->post("/boutique/{$store->id}/commander", [
        'items' => json_encode([['product_id' => $kit->id, 'quantity' => 2]]),
        'delivery_address' => 'Dakar',
        'payment_method' => 'mobile_money',
    ])->assertRedirect();

    expect($component->fresh()->stock_quantity)->toBe(3)
        ->and($kit->fresh()->availableStock())->toBe(1);
});
