<?php

use App\Models\AccountingEntry;
use App\Models\Store;
use App\Models\User;

test('merchant can view accounting summary and create a balanced journal entry', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('accounting.index'))
        ->assertOk()
        ->assertSee('Gestion comptable')
        ->assertSee('Bilan simplifié OHADA');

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
});
