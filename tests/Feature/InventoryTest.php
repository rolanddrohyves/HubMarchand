<?php

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Store;
use App\Models\StoreActionRequest;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\ProductDeletionRequestedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('authenticated user can view the organized inventory module without aggregate statistics', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'image_path' => 'products/catalogue.png',
    ]);
    $product->variants()->create([
        'size' => '42',
        'color' => 'Noir',
        'sku' => 'STOCK-VAR-001',
        'stock_quantity' => 3,
        'price' => 12000,
    ]);

    $response = $this->actingAs($user)->get('/stocks');

    $response->assertOk()
        ->assertSee('Gestion des stocks')
        ->assertSee('Catalogue')
        ->assertSee('Mouvements')
        ->assertSee('Fournisseurs')
        ->assertSee('Réapprovisionnements')
        ->assertSee('Catalogue produits')
        ->assertSee('data-product-live-search', false)
        ->assertSee('data-product-search-results', false)
        ->assertSee('data-product-catalog-default', false)
        ->assertSee('<dialog id="add-product-modal"', false)
        ->assertSee('<dialog id="add-trade-product-modal"', false)
        ->assertSee('id="open-add-product-modal"', false)
        ->assertSee('id="open-add-trade-product-modal"', false)
        ->assertSee('name="trade_value"', false)
        ->assertSee('name="provenance"', false)
        ->assertSee('name="supplier_id"', false)
        ->assertSee('name="reason" required maxlength="500"', false)
        ->assertSee('name="is_trade_item" value="1"', false)
        ->assertSee('Saisir le code-barres (facultatif)')
        ->assertSee('action="'.route('inventory.products.update', $product).'" enctype="multipart/form-data"', false)
        ->assertSee('name="image" type="file"', false)
        ->assertSee('storage/products/catalogue.png', false)
        ->assertSee('aria-label="Fiche produit :', false)
        ->assertSee('data-product-details-target="product-details-'.$product->id.'"', false)
        ->assertSee('<dialog id="product-details-'.$product->id.'"', false)
        ->assertSee('data-product-details-close', false)
        ->assertSee('data-product-details-edit-trigger="open-edit-product-'.$product->id.'"', false)
        ->assertSee('aria-label="Mouvement de stock :', false)
        ->assertSee('aria-label="Modifier le produit', false)
        ->assertSee('aria-label="Supprimer le produit', false)
        ->assertSee('data-variants-list', false)
        ->assertSee('data-add-variant', false)
        ->assertSee('value="STOCK-VAR-001"', false)
        ->assertSeeText('Produits actifs : 1')
        ->assertDontSee('Unités en stock')
        ->assertDontSee('Valeur du stock');
});

test('product search returns matching products as the user types and stays within the current store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'iPhone 12',
        'sku' => 'IPHONE-12',
        'category' => 'Téléphones',
        'image_path' => 'products/iphone-12.webp',
    ]);
    Product::factory()->create([
        'store_id' => Store::factory()->create()->id,
        'name' => 'iPhone 12 privé',
        'sku' => 'IPHONE-12-PRIVE',
    ]);

    $this->actingAs($user)
        ->getJson(route('inventory.products.search', ['q' => 'i']))
        ->assertOk()
        ->assertJsonCount(1, 'products')
        ->assertJsonPath('products.0.name', $product->name)
        ->assertJsonPath('products.0.image_url', asset('storage/'.$product->image_path))
        ->assertJsonPath('products.0.url', route('inventory.products.show', $product));

    $this->getJson(route('inventory.products.search', ['q' => 'iphone 12']))
        ->assertOk()
        ->assertJsonCount(1, 'products')
        ->assertJsonPath('products.0.name', $product->name);
});

test('inventory sections show only the selected management area', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    Product::factory()->create(['store_id' => $store->id]);
    Supplier::factory()->create(['store_id' => $store->id]);

    $movements = $this->actingAs($user)->get('/stocks?section=movements');
    $movements->assertOk()
        ->assertSee('Journal des mouvements')
        ->assertDontSee('Catalogue produits')
        ->assertDontSee('Ajouter un fournisseur');

    $suppliers = $this->actingAs($user)->get('/stocks?section=suppliers');
    $suppliers->assertOk()
        ->assertSee('Ajouter un fournisseur')
        ->assertDontSee('Journal des mouvements')
        ->assertDontSee('Créer un réapprovisionnement');

    $replenishment = $this->actingAs($user)->get('/stocks?section=replenishment');
    $replenishment->assertOk()
        ->assertSee('Créer un réapprovisionnement')
        ->assertSee('Créer le bon de commande')
        ->assertDontSee('Catalogue produits');
});

test('inventory rejects unknown sections', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/stocks?section=unknown')->assertNotFound();
});

test('user can add a product and initial stock movement', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Riz parfumé',
        'sku' => 'RIZ-001',
        'category' => 'Alimentaire',
        'provenance' => 'Marché Sandaga, Dakar',
        'supplier_name' => 'Grossiste Dakar',
        'supplier_contact_name' => 'Awa Ndiaye',
        'supplier_email' => 'grossiste@example.com',
        'supplier_phone' => '+221770000000',
        'supplier_address' => 'Dakar, Sénégal',
        'stock_quantity' => 25,
        'minimum_stock' => 5,
        'purchase_price' => 9000,
        'unit_price' => 12500,
    ]);

    $response->assertRedirect('/stocks');
    $this->assertDatabaseHas('products', ['sku' => 'RIZ-001', 'stock_quantity' => 25]);
    $this->assertDatabaseHas('stock_movements', ['type' => 'entry', 'quantity' => 25]);
    $product = Product::query()->where('sku', 'RIZ-001')->firstOrFail();
    $supplier = $store->suppliers()->where('name', 'Grossiste Dakar')->firstOrFail();
    expect($product->provenance)->toBe('Marché Sandaga, Dakar')
        ->and($product->suppliers->pluck('id')->all())->toContain($supplier->id)
        ->and($supplier->contact_name)->toBe('Awa Ndiaye')
        ->and($supplier->phone)->toBe('+221770000000')
        ->and($supplier->email)->toBe('grossiste@example.com')
        ->and($supplier->address)->toBe('Dakar, Sénégal');

    $this->actingAs($user)->get(route('inventory.products.show', $product))
        ->assertOk()
        ->assertSee('Origine : Marché Sandaga, Dakar')
        ->assertSee('Grossiste Dakar')
        ->assertSee('grossiste@example.com');

    $this->actingAs($user)->get('/stocks?section=suppliers')
        ->assertOk()
        ->assertSee('Grossiste Dakar')
        ->assertSee('Awa Ndiaye')
        ->assertSee('+221770000000');
});

test('user can select an existing supplier when adding a product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $supplier = Supplier::factory()->create([
        'store_id' => $store->id,
        'name' => 'Fournisseur déjà enregistré',
    ]);

    $this->actingAs($user)->get('/stocks')
        ->assertOk()
        ->assertSee('value="'.$supplier->id.'"', false)
        ->assertSee('Fournisseur déjà enregistré');

    $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Produit fournisseur existant',
        'sku' => 'FOURN-EXISTANT-001',
        'provenance' => 'Dépôt central, Dakar',
        'supplier_id' => $supplier->id,
        'stock_quantity' => 4,
        'minimum_stock' => 1,
        'purchase_price' => 1000,
        'unit_price' => 1500,
    ])->assertRedirect('/stocks');

    $product = Product::query()->where('sku', 'FOURN-EXISTANT-001')->firstOrFail();
    expect($product->provenance)->toBe('Dépôt central, Dakar')
        ->and($product->suppliers->pluck('id')->all())->toBe([$supplier->id])
        ->and($store->suppliers()->count())->toBe(1);
});

test('user cannot submit both an existing and a new supplier for one product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $supplier = Supplier::factory()->create(['store_id' => $store->id]);

    $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Produit avec deux fournisseurs',
        'sku' => 'FOURN-DOUBLE-001',
        'provenance' => 'Dépôt central, Dakar',
        'supplier_id' => $supplier->id,
        'supplier_name' => 'Nouveau grossiste',
        'stock_quantity' => 1,
        'minimum_stock' => 0,
        'purchase_price' => 100,
        'unit_price' => 200,
    ])->assertSessionHasErrors('supplier_name');

    $this->assertDatabaseMissing('products', [
        'store_id' => $store->id,
        'sku' => 'FOURN-DOUBLE-001',
    ]);
    expect($store->suppliers()->count())->toBe(1);
});

test('user cannot assign a supplier from another store to a new product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $otherStore = Store::factory()->create();
    $supplier = Supplier::factory()->create(['store_id' => $otherStore->id]);

    $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Produit fournisseur étranger',
        'sku' => 'FOURN-ETRANGER-001',
        'provenance' => 'Dépôt extérieur',
        'supplier_id' => $supplier->id,
        'stock_quantity' => 1,
        'minimum_stock' => 0,
        'purchase_price' => 100,
        'unit_price' => 200,
    ])->assertSessionHasErrors('supplier_id');

    $this->assertDatabaseMissing('products', [
        'store_id' => $store->id,
        'sku' => 'FOURN-ETRANGER-001',
    ]);
});

test('user must provide an article provenance and a supplier or provider', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Produit sans origine',
        'sku' => 'SANS-ORIGINE-001',
        'stock_quantity' => 1,
        'minimum_stock' => 0,
        'purchase_price' => 100,
        'unit_price' => 200,
    ])->assertSessionHasErrors(['provenance', 'supplier_name']);

    $this->assertDatabaseMissing('products', [
        'store_id' => $store->id,
        'sku' => 'SANS-ORIGINE-001',
    ]);
});

test('premium plans allow an unlimited number of products', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $premium = SubscriptionPlan::create([
        'name' => 'Premium',
        'product_limit' => null,
        'is_active' => true,
    ]);
    $store->update(['subscription_plan_id' => $premium->id]);

    foreach (range(1, 2) as $number) {
        $this->actingAs($user)->post('/stocks/produits', [
            'name' => "Produit Premium {$number}",
            'sku' => "PREMIUM-{$number}",
            'provenance' => 'Approvisionnement test',
            'supplier_name' => 'Fournisseur test',
            'stock_quantity' => 1,
            'minimum_stock' => 0,
            'purchase_price' => 100,
            'unit_price' => 200,
        ])->assertRedirect('/stocks');
    }

    expect($store->products()->count())->toBe(2);
});

test('finite plans prevent adding products after reaching their limit', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create([
        'name' => 'Essentiel',
        'product_limit' => 1,
        'is_active' => true,
    ]);
    $store->update(['subscription_plan_id' => $plan->id]);
    Product::factory()->create(['store_id' => $store->id]);

    $this->actingAs($user)
        ->post('/stocks/produits', [
            'name' => 'Produit refusé',
            'sku' => 'LIMIT-001',
            'provenance' => 'Approvisionnement test',
            'supplier_name' => 'Fournisseur test',
            'stock_quantity' => 1,
            'minimum_stock' => 0,
            'purchase_price' => 100,
            'unit_price' => 200,
        ])
        ->assertSessionHasErrors('product');

    expect($store->products()->count())->toBe(1);
});

test('inactive products are preserved and do not consume the active product allowance', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create([
        'name' => 'Essentiel test',
        'product_limit' => 2,
        'is_active' => true,
    ]);
    $store->update(['subscription_plan_id' => $plan->id]);
    Product::factory()->create(['store_id' => $store->id, 'is_active' => true]);
    Product::factory()->create(['store_id' => $store->id, 'is_active' => false]);

    $this->actingAs($user)
        ->post('/stocks/produits', [
            'name' => 'Deuxième produit actif',
            'sku' => 'ACTIVE-002',
            'provenance' => 'Approvisionnement test',
            'supplier_name' => 'Fournisseur test',
            'stock_quantity' => 1,
            'minimum_stock' => 0,
            'purchase_price' => 100,
            'unit_price' => 200,
        ])
        ->assertRedirect('/stocks');

    expect($store->activeProductCount())->toBe(2)
        ->and($store->products()->count())->toBe(3);

    $this->actingAs($user)
        ->post('/stocks/produits', [
            'name' => 'Produit actif de trop',
            'sku' => 'ACTIVE-003',
            'provenance' => 'Approvisionnement test',
            'supplier_name' => 'Fournisseur test',
            'stock_quantity' => 1,
            'minimum_stock' => 0,
            'purchase_price' => 100,
            'unit_price' => 200,
        ])
        ->assertSessionHasErrors('product');

    $this->actingAs($user)
        ->get(route('inventory.index'))
        ->assertOk()
        ->assertSee('Produits actifs :')
        ->assertSee('sur 2. Les produits inactifs et leurs données sont conservés.');
});

test('inactive products cannot be reactivated after the plan allowance is full', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create([
        'name' => 'Essentiel test',
        'product_limit' => 1,
        'is_active' => true,
    ]);
    $store->update(['subscription_plan_id' => $plan->id]);
    Product::factory()->create(['store_id' => $store->id, 'is_active' => true]);
    $inactiveProduct = Product::factory()->create(['store_id' => $store->id, 'is_active' => false]);

    $this->actingAs($user)
        ->put(route('inventory.products.update', $inactiveProduct), [
            'name' => $inactiveProduct->name,
            'sku' => $inactiveProduct->sku,
            'minimum_stock' => $inactiveProduct->minimum_stock,
            'purchase_price' => $inactiveProduct->purchase_price,
            'unit_price' => $inactiveProduct->unit_price,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('product');

    expect($inactiveProduct->fresh()->is_active)->toBeFalse()
        ->and($store->activeProductCount())->toBe(1);
});

test('stock movement updates quantity and prevents negative stock', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 10]);

    $response = $this->actingAs($user)->post("/stocks/produits/{$product->id}/mouvements", [
        'type' => 'exit',
        'quantity' => 4,
    ]);

    $response->assertRedirect(route('inventory.index', ['section' => 'movements']));
    expect($product->fresh()->stock_quantity)->toBe(6);

    $response = $this->actingAs($user)->post("/stocks/produits/{$product->id}/mouvements", [
        'type' => 'exit',
        'quantity' => 7,
    ]);

    $response->assertSessionHasErrors('quantity');
    expect($product->fresh()->stock_quantity)->toBe(6);
});

test('user cannot modify another stores product', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherStore = Store::factory()->create(['user_id' => $otherUser->id]);
    $product = Product::factory()->create(['store_id' => $otherStore->id]);

    $response = $this->actingAs($user)->post("/stocks/produits/{$product->id}/mouvements", [
        'type' => 'entry',
        'quantity' => 1,
    ]);

    $response->assertNotFound();
});

test('user can view and delete their product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Produit détail',
        'barcode' => null,
        'category' => null,
        'brand' => null,
    ]);

    $response = $this->actingAs($user)->get("/stocks/produits/{$product->id}");
    $response->assertOk()
        ->assertSee('Produit détail')
        ->assertSee('Détail de la fiche produit')
        ->assertDontSee('Non renseigné')
        ->assertDontSee('Non renseignée')
        ->assertDontSee('Aucun fournisseur associé')
        ->assertDontSee('Aucune variante');

    $response = $this->actingAs($user)->delete("/stocks/produits/{$product->id}", [
        'reason' => 'Produit ajouté par erreur.',
    ]);
    $response->assertRedirect('/stocks');
    $this->assertDatabaseMissing('products', ['id' => $product->id]);
    $this->assertDatabaseHas('platform_audit_logs', [
        'actor_id' => $user->id,
        'store_id' => $store->id,
        'action' => 'product.deleted',
        'description' => 'Produit '.$product->name.' — motif : Produit ajouté par erreur.',
    ]);
});

test('merchant must provide a reason before deleting a product without operations', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);

    $response = $this->actingAs($user)
        ->from('/stocks')
        ->delete("/stocks/produits/{$product->id}");

    $response->assertRedirect('/stocks')
        ->assertSessionHasErrors([
            'reason' => 'Veuillez indiquer le motif de cette suppression.',
        ]);
    $this->assertModelExists($product);
});

test('merchant must request super-admin approval to remove a product used in a sale', function () {
    $user = User::factory()->create();
    $superAdmin = User::factory()->create(['is_super_admin' => true]);
    $delegatedAdmin = User::factory()->create(['is_platform_admin' => true]);
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $order = SalesOrder::factory()->create(['store_id' => $store->id]);
    SalesOrderItem::factory()->create([
        'sales_order_id' => $order->id,
        'product_id' => $product->id,
    ]);
    Notification::fake();

    $this->actingAs($user)
        ->get(route('inventory.index'))
        ->assertOk()
        ->assertSee('Demander au super administrateur');

    $response = $this->actingAs($user)
        ->from('/stocks')
        ->delete("/stocks/produits/{$product->id}", [
            'reason' => 'Produit retiré du catalogue à la demande du marchand.',
        ]);

    $response->assertRedirect('/stocks')
        ->assertSessionHas('status', 'Votre demande de suppression a été envoyée au super administrateur. L’article reste dans votre catalogue jusqu’à sa décision.');
    $this->assertModelExists($product);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => true]);
    $this->assertDatabaseHas('sales_order_items', ['product_id' => $product->id]);

    $actionRequest = StoreActionRequest::query()->where('subject_id', $product->id)->firstOrFail();
    expect($actionRequest->status)->toBe('pending')
        ->and($actionRequest->requested_by)->toBe($user->id)
        ->and($product->fresh()->is_active)->toBeTrue();
    Notification::assertSentTo(
        $superAdmin,
        ProductDeletionRequestedNotification::class,
        fn (ProductDeletionRequestedNotification $notification, array $channels): bool => $notification->store->is($store)
            && $notification->product->is($product)
            && $notification->reason === 'Produit retiré du catalogue à la demande du marchand.'
            && $channels === ['database', 'mail'],
    );
    Notification::assertNotSentTo($delegatedAdmin, ProductDeletionRequestedNotification::class);

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('Demandes envoyées au super administrateur')
        ->assertSee('En attente du super administrateur')
        ->assertDontSee(route('settings.action-requests.approve', $actionRequest));
});

test('product detail exposes its editor in a modal', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Produit à modifier',
        'provenance' => 'Marché Sandaga, Dakar',
    ]);
    $supplier = Supplier::factory()->create([
        'store_id' => $store->id,
        'name' => 'Grossiste Dakar',
        'phone' => '+221770000000',
    ]);
    $product->suppliers()->attach($supplier);
    $product->variants()->create([
        'size' => 'M',
        'color' => 'Bleu',
        'sku' => 'VAR-EDIT-003',
        'stock_quantity' => 3,
        'price' => 2500,
    ]);

    $this->actingAs($user)->get("/stocks/produits/{$product->id}")
        ->assertOk()
        ->assertSee('id="open-edit-product-modal"', false)
        ->assertSee('<dialog id="edit-product-modal"', false)
        ->assertSee('action="'.route('inventory.products.update', $product).'"', false)
        ->assertSee('name="provenance"', false)
        ->assertSee('name="is_trade_item" value="1"', false)
        ->assertSee('Mode de vente')
        ->assertSee('Vente simple')
        ->assertSee('Origine : Marché Sandaga, Dakar')
        ->assertSee('Grossiste Dakar')
        ->assertSee('+221770000000')
        ->assertSee('name="_return_to" value="detail"', false)
        ->assertSee('name="variants_present" value="1"', false)
        ->assertSee('value="VAR-EDIT-003"', false)
        ->assertSee('Taille: M')
        ->assertSee('Couleur: Bleu');
});

test('user can update the stock quantity of a regular product', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'stock_quantity' => 3,
    ]);

    $this->actingAs($user)->from('/stocks')->put(route('inventory.products.update', $product), [
        'name' => $product->name,
        'sku' => $product->sku,
        'product_type' => 'standard',
        'unit' => 'pièce',
        'stock_quantity' => 8,
        'minimum_stock' => $product->minimum_stock,
        'purchase_price' => $product->purchase_price,
        'unit_price' => $product->unit_price,
    ])->assertRedirect('/stocks')->assertSessionHasNoErrors();

    expect($product->fresh()->stock_quantity)->toBe(8);
});

test('user can classify an existing product as a trade item and switch it back', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'category' => 'Épicerie',
        'purchase_price' => 900,
        'unit_price' => 1500,
        'stock_quantity' => 8,
    ]);
    $updateData = [
        'name' => $product->name,
        'sku' => $product->sku,
        'product_type' => 'standard',
        'unit' => 'pièce',
        'stock_quantity' => $product->stock_quantity,
        'minimum_stock' => $product->minimum_stock,
        'purchase_price' => $product->purchase_price,
        'unit_price' => $product->unit_price,
        'is_trade_item' => 1,
    ];

    $this->actingAs($user)
        ->from('/stocks')
        ->put(route('inventory.products.update', $product), $updateData)
        ->assertRedirect('/stocks')
        ->assertSessionHas('status', 'Produit mis à jour et classé comme article de troc.');

    expect($product->fresh()->is_trade_item)->toBeTrue()
        ->and($product->fresh()->unit_price)->toBe(1500)
        ->and($product->fresh()->purchase_price)->toBe(900)
        ->and($product->fresh()->stock_quantity)->toBe(8)
        ->and($product->fresh()->category)->toBe('Épicerie');

    $this->actingAs($user)
        ->from('/stocks')
        ->put(route('inventory.products.update', $product), [...$updateData, 'is_trade_item' => 0])
        ->assertRedirect('/stocks')
        ->assertSessionHasNoErrors();

    expect($product->fresh()->is_trade_item)->toBeFalse();
});

test('user can update a product from its detail modal and return to the detail page', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Ancien nom']);
    $product->variants()->create([
        'size' => 'S',
        'color' => 'Rouge',
        'sku' => 'ANCIEN-VAR',
        'stock_quantity' => 2,
        'price' => 5000,
    ]);
    $detailUrl = route('inventory.products.show', $product);

    $response = $this->actingAs($user)
        ->from($detailUrl)
        ->put(route('inventory.products.update', $product), [
            '_form' => 'product-detail-edit',
            '_return_to' => 'detail',
            'custom_attributes_present' => 1,
            'name' => 'Nouveau nom depuis la fiche',
            'sku' => $product->sku,
            'provenance' => 'Marché central, Thiès',
            'product_type' => 'fashion',
            'brand' => 'Atelier',
            'unit' => 'pièce',
            'custom_attributes' => [['name' => 'Taille', 'value' => 'M']],
            'variants_present' => 1,
            'variants' => [['size' => 'M', 'color' => 'Bleu', 'sku' => 'NOUVELLE-VAR', 'stock_quantity' => 4, 'price' => 7000]],
            'minimum_stock' => 2,
            'purchase_price' => 3000,
            'unit_price' => 6000,
            'is_active' => 1,
        ]);

    $response->assertRedirect($detailUrl);
    expect($product->fresh()->name)->toBe('Nouveau nom depuis la fiche')
        ->and($product->fresh()->provenance)->toBe('Marché central, Thiès')
        ->and($product->fresh()->custom_attributes)->toBe([['name' => 'Taille', 'value' => 'M']])
        ->and($product->fresh()->variants)->toHaveCount(1)
        ->and($product->fresh()->variants->first()->sku)->toBe('NOUVELLE-VAR');
});

test('validation errors reopen the product detail editor with submitted values', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $detailUrl = route('inventory.products.show', $product);

    $this->actingAs($user)
        ->from($detailUrl)
        ->put(route('inventory.products.update', $product), [
            '_form' => 'product-detail-edit',
            '_return_to' => 'detail',
            'name' => 'Valeur conservée',
            'sku' => $product->sku,
            'minimum_stock' => -1,
            'purchase_price' => 100,
            'unit_price' => 200,
        ])
        ->assertRedirect($detailUrl)
        ->assertSessionHasErrors('minimum_stock');

    $this->get($detailUrl)
        ->assertOk()
        ->assertSee('data-reopen="true"', false)
        ->assertSee('value="Valeur conservée"', false);
});

test('user can modify their product from the catalogue action', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    Storage::disk('public')->put('products/ancienne.png', 'ancienne image');
    $product = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Ancien nom',
        'image_path' => 'products/ancienne.png',
    ]);

    $response = $this->actingAs($user)->put("/stocks/produits/{$product->id}", [
        'name' => 'Nouveau nom',
        'sku' => $product->sku,
        'barcode' => '987654321',
        'category' => 'Nouvelle catégorie',
        'provenance' => 'Dépôt central, Dakar',
        'minimum_stock' => 4,
        'purchase_price' => 3000,
        'unit_price' => 6000,
        'image' => UploadedFile::fake()->image('nouvelle.png'),
        'is_active' => 1,
        'variants_present' => 1,
        'variants' => [['size' => 'L', 'color' => 'Noir', 'sku' => 'CATALOGUE-VAR', 'stock_quantity' => 5, 'price' => 6500]],
    ]);

    $response->assertRedirect('/stocks');
    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => 'Nouveau nom',
        'category' => 'Nouvelle catégorie',
        'provenance' => 'Dépôt central, Dakar',
        'unit_price' => 6000,
    ]);
    expect($product->fresh()->variants)->toHaveCount(1)
        ->and($product->fresh()->variants->first()->sku)->toBe('CATALOGUE-VAR');
    Storage::disk('public')->assertMissing('products/ancienne.png');
    Storage::disk('public')->assertExists($product->fresh()->image_path);
});

test('variant updates preserve existing rows unless the editor explicitly submits its variant list', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);
    $product->variants()->create([
        'size' => 'M',
        'color' => 'Vert',
        'sku' => 'VAR-PRESERVE',
        'stock_quantity' => 2,
        'price' => 4500,
    ]);
    $updateData = [
        'name' => $product->name,
        'sku' => $product->sku,
        'minimum_stock' => $product->minimum_stock,
        'purchase_price' => $product->purchase_price,
        'unit_price' => $product->unit_price,
    ];

    $this->actingAs($user)->put(route('inventory.products.update', $product), $updateData)
        ->assertRedirect('/stocks');
    expect($product->fresh()->variants)->toHaveCount(1);

    $this->actingAs($user)->put(route('inventory.products.update', $product), [
        ...$updateData,
        'variants_present' => 1,
    ])->assertRedirect('/stocks');
    expect($product->fresh()->variants)->toBeEmpty();
});

test('user can switch between standalone stock and a component-tracked kit', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $component = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 12]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 4]);

    $this->actingAs($user)->put("/stocks/produits/{$product->id}", [
        'name' => $product->name,
        'sku' => $product->sku,
        'product_type' => 'bundle',
        'bundle_mode' => 'components',
        'unit' => 'kit',
        'components' => [['product_id' => $component->id, 'quantity' => 3]],
        'minimum_stock' => 1,
        'purchase_price' => 0,
        'unit_price' => 5000,
    ])->assertRedirect('/stocks');

    expect($product->fresh()->availableStock())->toBe(4);

    $this->actingAs($user)->put("/stocks/produits/{$product->id}", [
        'name' => $product->name,
        'sku' => $product->sku,
        'product_type' => 'standard',
        'unit' => 'pièce',
        'stock_quantity' => 7,
        'minimum_stock' => 1,
        'purchase_price' => 1000,
        'unit_price' => 5000,
    ])->assertRedirect('/stocks');

    expect($product->fresh()->stock_quantity)->toBe(7)
        ->and($product->fresh()->components()->count())->toBe(0);
});

test('user cannot delete another stores product', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherStore = Store::factory()->create(['user_id' => $otherUser->id]);
    $product = Product::factory()->create(['store_id' => $otherStore->id]);

    $response = $this->actingAs($user)->delete("/stocks/produits/{$product->id}");

    $response->assertNotFound();
    $this->assertDatabaseHas('products', ['id' => $product->id]);
});

test('user can add a product with catalog details and variants', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Polo marchand',
        'sku' => 'POLO-001',
        'barcode' => '1234567890123',
        'category' => 'Mode',
        'provenance' => 'Marché Sandaga, Dakar',
        'supplier_name' => 'Grossiste Mode',
        'stock_quantity' => 10,
        'minimum_stock' => 2,
        'purchase_price' => 5000,
        'unit_price' => 8500,
        'image' => UploadedFile::fake()->image('polo.png'),
        'variants' => [
            ['size' => 'M', 'color' => 'Bleu', 'sku' => 'POLO-001-M-BLEU', 'stock_quantity' => 5, 'price' => 8500],
        ],
    ]);

    $response->assertRedirect('/stocks');
    $product = Product::query()->where('sku', 'POLO-001')->firstOrFail();
    expect($product->purchase_price)->toBe(5000);
    expect($product->variants)->toHaveCount(1);
    Storage::disk('public')->assertExists($product->image_path);
});

test('user can add a trade article with a barcode, value, image, and opening stock', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->post('/stocks/produits', [
        '_form' => 'trade-product-create',
        'is_trade_item' => '1',
        'name' => 'Téléphone reçu',
        'sku' => 'TROC-PHONE-01',
        'barcode' => '9876543210123',
        'provenance' => 'Client du troc, Dakar',
        'supplier_name' => 'Awa Ndiaye',
        'stock_quantity' => 2,
        'minimum_stock' => 0,
        'trade_value' => 50000,
        'image' => UploadedFile::fake()->image('telephone.png'),
    ]);

    $response->assertRedirect('/stocks')->assertSessionHasNoErrors();
    $product = Product::query()->where('sku', 'TROC-PHONE-01')->firstOrFail();
    expect($product->is_trade_item)->toBeTrue()
        ->and($product->barcode)->toBe('9876543210123')
        ->and($product->provenance)->toBe('Client du troc, Dakar')
        ->and($product->purchase_price)->toBe(50000)
        ->and($product->unit_price)->toBe(50000)
        ->and($product->stock_quantity)->toBe(2);
    expect($product->suppliers->first()->name)->toBe('Awa Ndiaye');
    $this->assertDatabaseHas('stock_movements', [
        'product_id' => $product->id,
        'type' => 'entry',
        'quantity' => 2,
        'stock_after' => 2,
    ]);
    Storage::disk('public')->assertExists($product->image_path);
});

test('user can add product-specific details and a component-tracked kit', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $shirt = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'T-shirt bleu',
        'stock_quantity' => 13,
        'product_type' => 'fashion',
        'brand' => 'Atelier Dakar',
        'unit' => 'pièce',
        'custom_attributes' => [
            ['name' => 'Taille', 'value' => 'M'],
            ['name' => 'Couleur', 'value' => 'Bleu'],
        ],
    ]);
    $jeans = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Jean noir',
        'stock_quantity' => 5,
    ]);

    $this->actingAs($user)->post('/stocks/produits', [
        'name' => 'Tenue complète',
        'sku' => 'TENUE-001',
        'product_type' => 'bundle',
        'bundle_mode' => 'components',
        'unit' => 'ensemble',
        'stock_quantity' => '',
        'provenance' => 'Assemblage à Dakar',
        'supplier_name' => 'Atelier local',
        'minimum_stock' => 1,
        'purchase_price' => 0,
        'unit_price' => 18000,
        'components' => [
            ['product_id' => $shirt->id, 'quantity' => 2],
            ['product_id' => $jeans->id, 'quantity' => 1],
        ],
    ])->assertRedirect('/stocks');

    $kit = Product::query()->where('sku', 'TENUE-001')->with('components')->firstOrFail();
    expect($shirt->fresh()->brand)->toBe('Atelier Dakar')
        ->and($shirt->fresh()->custom_attributes)->toBe([
            ['name' => 'Taille', 'value' => 'M'],
            ['name' => 'Couleur', 'value' => 'Bleu'],
        ])
        ->and($kit->stock_quantity)->toBe(0)
        ->and($kit->availableStock())->toBe(5)
        ->and($kit->components)->toHaveCount(2);
});

test('kit composition rejects nested products and products from another store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $otherStore = Store::factory()->create();
    $foreignProduct = Product::factory()->create(['store_id' => $otherStore->id]);

    $response = $this->actingAs($user)->from('/stocks')->post('/stocks/produits', [
        'name' => 'Kit invalide',
        'sku' => 'KIT-INVALID',
        'product_type' => 'bundle',
        'bundle_mode' => 'components',
        'unit' => 'kit',
        'provenance' => 'Assemblage à Dakar',
        'supplier_name' => 'Atelier local',
        'minimum_stock' => 0,
        'purchase_price' => 0,
        'unit_price' => 1000,
        'components' => [['product_id' => $foreignProduct->id, 'quantity' => 1]],
    ]);

    $response->assertSessionHasErrors('components.0.product_id');
    $this->assertDatabaseMissing('products', ['store_id' => $store->id, 'sku' => 'KIT-INVALID']);
});

test('low stock filter uses calculated kit availability', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $lowComponent = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 8]);
    $availableComponent = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 9]);
    $lowKit = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Kit sous seuil',
        'product_type' => 'bundle',
        'minimum_stock' => 2,
    ]);
    $availableKit = Product::factory()->create([
        'store_id' => $store->id,
        'name' => 'Kit disponible',
        'product_type' => 'bundle',
        'minimum_stock' => 2,
    ]);
    $lowKit->components()->attach($lowComponent->id, ['quantity' => 3]);
    $availableKit->components()->attach($availableComponent->id, ['quantity' => 3]);

    $this->actingAs($user)->get('/stocks?stock=low')
        ->assertOk()
        ->assertSee('Kit sous seuil')
        ->assertDontSee('Kit disponible');
});

test('user receives an error when adding a product with an oversized image', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)
        ->from('/stocks')
        ->followingRedirects()
        ->post('/stocks/produits', [
            '_form' => 'product-create',
            'name' => 'Polo marchand',
            'sku' => 'POLO-002',
            'provenance' => 'Marché Sandaga, Dakar',
            'supplier_name' => 'Grossiste Mode',
            'stock_quantity' => 10,
            'minimum_stock' => 2,
            'purchase_price' => 5000,
            'unit_price' => 8500,
            'image' => UploadedFile::fake()->image('polo.png')->size(2049),
        ]);

    $response->assertOk()
        ->assertSee('La taille de l’image ne doit pas dépasser 2 Mo.')
        ->assertSee('data-reopen="true"', false);
    $this->assertDatabaseMissing('products', ['sku' => 'POLO-002']);
});

test('user can add a supplier and create a purchase order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $product = Product::factory()->create(['store_id' => $store->id]);

    $response = $this->actingAs($user)->post('/stocks/fournisseurs', [
        'name' => 'Grossiste Dakar',
        'contact_name' => 'Awa Ndiaye',
        'email' => 'grossiste@example.com',
        'phone' => '+221770000000',
    ]);

    $response->assertRedirect(route('inventory.index', ['section' => 'suppliers']));
    $supplier = Supplier::query()->where('name', 'Grossiste Dakar')->firstOrFail();

    $response = $this->actingAs($user)->post('/stocks/bons-de-commande', [
        'supplier_id' => $supplier->id,
        'product_id' => $product->id,
        'quantity' => 20,
        'unit_price' => 4500,
        'expected_at' => now()->addDays(5)->toDateString(),
    ]);

    $response->assertRedirect(route('inventory.index', ['section' => 'replenishment']));
    $this->assertDatabaseHas('purchase_orders', [
        'store_id' => $store->id,
        'supplier_id' => $supplier->id,
        'status' => 'ordered',
        'total_amount' => 90000,
    ]);
    expect($product->fresh()->suppliers->pluck('id')->all())->toContain($supplier->id);

    $supplierSection = $this->actingAs($user)->get('/stocks?section=suppliers');
    $supplierSection->assertSee('Grossiste Dakar');
});

test('receiving a purchase order updates stock and records movements', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $supplier = Supplier::factory()->create(['store_id' => $store->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'stock_quantity' => 3]);
    $order = PurchaseOrder::factory()->create([
        'store_id' => $store->id,
        'supplier_id' => $supplier->id,
        'user_id' => $user->id,
        'status' => 'ordered',
    ]);
    $order->items()->create(['product_id' => $product->id, 'quantity' => 7, 'unit_price' => 4200]);

    $response = $this->actingAs($user)->post("/stocks/bons-de-commande/{$order->id}/receptionner");

    $response->assertRedirect(route('inventory.index', ['section' => 'replenishment']));
    expect($product->fresh()->stock_quantity)->toBe(10);
    expect($product->fresh()->purchase_price)->toBe(4200);
    expect($order->fresh()->status)->toBe('received');
    $this->assertDatabaseHas('stock_movements', [
        'product_id' => $product->id,
        'type' => 'entry',
        'quantity' => 7,
        'stock_after' => 10,
    ]);
});
