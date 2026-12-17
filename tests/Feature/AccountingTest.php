<?php

use App\Models\AccountingEntry;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;

test('merchant can view accounting summary and create a balanced journal entry', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'reference' => 'CMD-COMPTA-001',
        'total_amount' => 25000,
        'paid_amount' => 25000,
        'ordered_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('accounting.index'))
        ->assertOk()
        ->assertSee('Comptabilité')
        ->assertSee('Situation financière simplifiée')
        ->assertSee('Client, caisse ou banque')
        ->assertSee('Ventes de produits')
        ->assertSee('Espèces en caisse')
        ->assertSee('Fournisseurs à payer')
        ->assertDontSee('411 / 571 / 521')
        ->assertDontSee('37 · Stocks')
        ->assertDontSee('401 · Dettes fournisseurs');

    $this->actingAs($user)
        ->post(route('accounting.entries.store'), [
            'entry_date' => today()->toDateString(),
            'reference' => 'FAC-2026-001',
            'label' => 'Vente comptoir',
            'debit_account' => '571',
            'credit_account' => '701',
            'amount' => 25000,
            'description' => 'Encaissement enregistré.',
        ])
        ->assertRedirect();

    $entry = AccountingEntry::query()->where('store_id', $store->id)->firstOrFail();

    expect($entry->label)->toBe('Vente comptoir')
        ->and($entry->amount)->toBe(25000)
        ->and($entry->debit_account)->toBe('571')
        ->and($entry->credit_account)->toBe('701')
        ->and($entry->recorded_by)->toBe($user->id);

    $this->actingAs($user)
        ->get(route('accounting.index'))
        ->assertOk()
        ->assertSee('Espèces en caisse')
        ->assertSee('Ventes de produits')
        ->assertDontSee('571 / 701');
});
