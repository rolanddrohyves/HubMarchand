<?php

use App\Models\B2bDocument;
use App\Models\B2bPayment;
use App\Models\Customer;
use App\Models\Store;
use App\Models\User;

test('b2b invoice payments record their method and date while updating the outstanding balance', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $customer = Customer::factory()->create(['store_id' => $store->id]);
    $document = B2bDocument::query()->create([
        'store_id' => $store->id,
        'customer_id' => $customer->id,
        'number' => 'INV-'.fake()->unique()->numerify('######'),
        'type' => 'invoice',
        'status' => 'sent',
        'issued_at' => today(),
        'total_amount' => 25000,
        'paid_amount' => 0,
    ]);

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/paiements", [
        'amount' => 12000,
        'payment_method' => 'mobile_money',
        'paid_at' => today()->toDateString(),
        'note' => 'Référence mobile 123',
    ])->assertRedirect();

    expect($document->fresh()->paid_amount)->toBe(12000)
        ->and($document->fresh()->outstandingAmount())->toBe(13000)
        ->and($document->fresh()->status)->toBe('partially_paid');
    $this->assertDatabaseHas('b2b_payments', [
        'b2b_document_id' => $document->id,
        'recorded_by' => $user->id,
        'amount' => 12000,
        'payment_method' => 'mobile_money',
        'note' => 'Référence mobile 123',
    ]);
    expect(B2bPayment::query()->where('b2b_document_id', $document->id)->firstOrFail()->paid_at->toDateString())
        ->toBe(today()->toDateString());
    $this->actingAs($user)->get("/facturation-b2b/{$document->id}")
        ->assertOk()
        ->assertSee('Historique des règlements')
        ->assertSee('Référence mobile 123')
        ->assertSee('Enregistrer un règlement');

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/paiements", [
        'amount' => 13001,
        'payment_method' => 'cash',
        'paid_at' => today()->toDateString(),
    ])->assertSessionHasErrors('amount');

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/paiements", [
        'amount' => 1,
        'payment_method' => 'cash',
        'paid_at' => today()->addDay()->toDateString(),
    ])->assertSessionHasErrors('paid_at');

    expect($document->fresh()->paid_amount)->toBe(12000)
        ->and(B2bPayment::query()->where('b2b_document_id', $document->id)->count())->toBe(1);

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/paiements", [
        'amount' => 13000,
        'payment_method' => 'cash',
        'paid_at' => today()->toDateString(),
    ])->assertRedirect();

    expect($document->fresh()->paid_amount)->toBe(25000)
        ->and($document->fresh()->status)->toBe('paid')
        ->and(B2bPayment::query()->where('b2b_document_id', $document->id)->count())->toBe(2);
});

test('b2b documents cannot receive payments across stores or bypass payment records by changing status', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $otherStore = Store::factory()->create();
    $customer = Customer::factory()->create(['store_id' => $otherStore->id]);
    $document = B2bDocument::query()->create([
        'store_id' => $otherStore->id,
        'customer_id' => $customer->id,
        'number' => 'INV-'.fake()->unique()->numerify('######'),
        'type' => 'invoice',
        'status' => 'sent',
        'issued_at' => today(),
        'total_amount' => 10000,
    ]);

    $this->actingAs($user)->post("/facturation-b2b/{$document->id}/paiements", [
        'amount' => 1000,
        'payment_method' => 'cash',
        'paid_at' => today()->toDateString(),
    ])->assertNotFound();

    $localCustomer = Customer::factory()->create(['store_id' => $store->id]);
    $localDocument = B2bDocument::query()->create([
        'store_id' => $store->id,
        'customer_id' => $localCustomer->id,
        'number' => 'INV-'.fake()->unique()->numerify('######'),
        'type' => 'invoice',
        'status' => 'sent',
        'issued_at' => today(),
        'total_amount' => 10000,
    ]);

    $this->actingAs($user)->put("/facturation-b2b/{$localDocument->id}/statut", [
        'status' => 'paid',
        'paid_amount' => 10000,
    ])->assertSessionHasErrors('status');

    expect($localDocument->fresh()->paid_amount)->toBe(0)
        ->and($localDocument->fresh()->status)->toBe('sent')
        ->and(B2bPayment::query()->where('b2b_document_id', $localDocument->id)->count())->toBe(0);

    $quote = B2bDocument::query()->create([
        'store_id' => $store->id,
        'customer_id' => $localCustomer->id,
        'number' => 'DEV-'.fake()->unique()->numerify('######'),
        'type' => 'quote',
        'status' => 'sent',
        'issued_at' => today(),
        'total_amount' => 10000,
    ]);

    $this->actingAs($user)->post("/facturation-b2b/{$quote->id}/paiements", [
        'amount' => 1000,
        'payment_method' => 'cash',
        'paid_at' => today()->toDateString(),
    ])->assertSessionHasErrors('amount');

    expect(B2bPayment::query()->where('b2b_document_id', $quote->id)->exists())->toBeFalse();
});
