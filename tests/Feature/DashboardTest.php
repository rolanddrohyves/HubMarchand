<?php

use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;

test('homepage shows only store modules instead of dashboard metrics', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    SalesOrder::factory()->create([
        'store_id' => $store->id,
        'status' => 'paid',
        'total_amount' => 100000,
        'ordered_at' => now(),
    ]);

    $response = $this->actingAs($user)->get('/accueil');

    $response->assertOk()
        ->assertSee('Vos outils de gestion')
        ->assertSee('Gestion du stock')
        ->assertSee('Caisse')
        ->assertSee(route('inventory.index'))
        ->assertDontSee('Navigation des modules')
        ->assertDontSee('Vue d’ensemble')
        ->assertDontSee('Finances du jour')
        ->assertDontSee('Panier moyen du jour')
        ->assertDontSee('100 000 F CFA');
});

test('homepage keeps disabled modules visible but prevents opening them', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'enabled_modules' => ['stock'],
    ]);

    $response = $this->actingAs($user)->get('/accueil');

    $response->assertOk()
        ->assertSee('Gestion du stock')
        ->assertSee(route('inventory.index'))
        ->assertSee('Caisse')
        ->assertSee('Non disponible')
        ->assertDontSee(route('pos.index'));
});
