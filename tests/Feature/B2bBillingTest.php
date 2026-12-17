<?php

use App\Models\B2bDocument;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;

test('professional customer can receive a quote and convert it to invoice', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id, 'segment' => 'professionnel']);
    $product = Product::factory()->create(['store_id' => $store->id, 'unit_price' => 10000]);

    $response = $this->actingAs($user)->post('/facturation-b2b', [
        'customer_id' => $customer->id,
        'type' => 'quote',
        'discount_percent' => 10,
        'items' => [['product_id' => $product->id, 'quantity' => 2, 'discount_percent' => 0]],
    ]);
    $response->assertRedirect();
    $quote = B2bDocument::query()->where('type', 'quote')->firstOrFail();
    expect($quote->tax_rate)->toBe(18)
        ->and($quote->tax_base_amount)->toBe(18000)
        ->and($quote->tax_amount)->toBe(3240)
        ->and($quote->total_amount)->toBe(21240)
        ->and($quote->number)->toStartWith('DEV-');

    $this->actingAs($user)->post("/facturation-b2b/{$quote->id}/convertir")->assertRedirect();
    $this->assertDatabaseHas('b2b_documents', [
        'source_document_id' => $quote->id,
        'type' => 'invoice',
        'status' => 'sent',
        'tax_base_amount' => 18000,
        'tax_amount' => 3240,
        'total_amount' => 21240,
    ]);
});

test('billing dashboard summarizes invoices and filters documents by search, type and status', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create([
        'store_id' => $store->id,
        'name' => 'Entreprise Baobab',
        'segment' => 'professionnel',
    ]);
    $invoice = B2bDocument::factory()->forStore($store)->create([
        'customer_id' => $customer->id,
        'number' => 'FAC-BAOBAB-001',
        'type' => 'invoice',
        'status' => 'partially_paid',
        'total_amount' => 25000,
        'paid_amount' => 5000,
        'due_at' => today()->subDay(),
    ]);
    B2bDocument::factory()->forStore($store)->create([
        'customer_id' => $customer->id,
        'number' => 'DEV-BAOBAB-001',
        'type' => 'quote',
        'status' => 'draft',
    ]);
    B2bDocument::factory()->forStore($store)->create([
        'number' => 'FAC-BAOBAB-002',
        'type' => 'invoice',
        'status' => 'paid',
        'total_amount' => 10000,
        'paid_amount' => 10000,
    ]);

    $this->actingAs($user)
        ->get(route('billing.index'))
        ->assertOk()
        ->assertSee('Factures à encaisser')
        ->assertSee('25 000 F CFA')
        ->assertSee('20 000 F CFA')
        ->assertSee('Devis actifs')
        ->assertSee('Paiements en retard')
        ->assertSee('FAC-BAOBAB-001')
        ->assertSee('DEV-BAOBAB-001')
        ->assertSee('<dialog id="document-modal"', false)
        ->assertSee('data-live-search', false)
        ->assertSee('data-live-search-input', false)
        ->assertSee('id="open-document-modal"', false);

    $this->get(route('billing.index', [
        'search' => $invoice->number,
        'type' => 'invoice',
        'status' => 'partially_paid',
    ]))
        ->assertOk()
        ->assertSee('FAC-BAOBAB-001')
        ->assertDontSee('DEV-BAOBAB-001')
        ->assertDontSee('FAC-BAOBAB-002');

    $this->get(route('billing.index', ['search' => 'Entreprise Baobab']))
        ->assertOk()
        ->assertSee('FAC-BAOBAB-001')
        ->assertSee('DEV-BAOBAB-001');
});

test('billing document form reopens in its modal after validation errors', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->from(route('billing.index'))
        ->followingRedirects()
        ->post(route('billing.store'), [])
        ->assertOk()
        ->assertSee('documentModal.showModal()', false)
        ->assertSee('role="alert"', false);
});

test('b2b invoice numbers are unique and sequential by fiscal year', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'invoice_prefix' => 'FAC',
        'tax_rate' => 18,
    ]);
    $customer = Customer::factory()->create(['store_id' => $store->id, 'segment' => 'professionnel']);
    $product = Product::factory()->create(['store_id' => $store->id, 'unit_price' => 5000]);
    $year = now()->format('Y');

    $this->actingAs($user)->post('/facturation-b2b', [
        'customer_id' => $customer->id,
        'type' => 'invoice',
        'tax_rate' => 0,
        'discount_percent' => 0,
        'items' => [['product_id' => $product->id, 'quantity' => 1, 'discount_percent' => 0]],
    ]);
    $this->actingAs($user)->post('/facturation-b2b', [
        'customer_id' => $customer->id,
        'type' => 'invoice',
        'tax_rate' => 0,
        'discount_percent' => 0,
        'items' => [['product_id' => $product->id, 'quantity' => 1, 'discount_percent' => 0]],
    ]);

    $documents = B2bDocument::query()->where('store_id', $store->id)->where('type', 'invoice')->orderBy('fiscal_sequence')->get();

    expect($documents)->toHaveCount(2)
        ->and($documents->pluck('number')->all())->toBe([
            "FAC-{$year}-000001",
            "FAC-{$year}-000002",
        ]);
});

test('b2b documents cannot cross store boundaries', function () {
    $user = User::factory()->create();
    $otherStore = Store::factory()->create();
    $customer = Customer::factory()->create(['store_id' => $otherStore->id, 'segment' => 'professionnel']);
    $document = B2bDocument::create([
        'store_id' => $otherStore->id, 'customer_id' => $customer->id, 'number' => 'INV-OTHER-1',
        'type' => 'invoice', 'status' => 'sent', 'issued_at' => today(), 'total_amount' => 1000,
    ]);

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/convertir")->assertNotFound();
});
