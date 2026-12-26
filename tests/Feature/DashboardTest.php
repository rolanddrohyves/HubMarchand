<?php

use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Str;

test('homepage shows store statistics and quick access to modules', function () {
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
        ->assertSee('Navigation principale')
        ->assertSee('Actions du compte')
        ->assertSee('name="q"', false)
        ->assertSee($store->name)
        ->assertSee('aria-label="Afficher les notifications', false)
        ->assertSee($user->name)
        ->assertSee('Bienvenue, '.$user->name)
        ->assertSee('Propriétaire')
        ->assertSee('aria-label="Notifications', false)
        ->assertSee('aria-label="Déconnexion"', false)
        ->assertDontSee('<span>Notifications</span>', false)
        ->assertDontSee('>Déconnexion<', false)
        ->assertSee('aria-current="page"', false)
        ->assertDontSee('Vue d’ensemble')
        ->assertSee('Finances du jour')
        ->assertSee('Panier moyen du jour')
        ->assertSee('100 000 F CFA')
        ->assertSee('Aucune notification pour le moment.')
        ->assertDontSee('Vos outils de gestion')
        ->assertSee(route('inventory.index'))
        ->assertViewHas('todayRevenue', 100000)
        ->assertViewHas('todaySalesCount', 1);
});

test('homepage keeps disabled modules visible but prevents opening them', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'enabled_modules' => ['stock'],
    ]);

    $response = $this->actingAs($user)->get('/accueil');

    $response->assertOk()
        ->assertSee(route('inventory.index'))
        ->assertDontSee('Vos outils de gestion')
        ->assertDontSee(route('pos.index'));
});

test('notification dropdown shows the five latest notifications on the current page', function () {
    $user = User::factory()->create();
    Store::factory()->create(['user_id' => $user->id]);

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'TestNotification',
        'data' => ['title' => 'Notification ancienne'],
        'read_at' => now(),
        'created_at' => now()->subMinutes(10),
    ]);

    foreach (range(1, 5) as $number) {
        $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'TestNotification',
            'data' => [
                'title' => "Notification récente {$number}",
                'message' => "Détail {$number}",
            ],
            'read_at' => $number === 1 ? now() : null,
            'created_at' => now()->subMinutes(5 - $number),
        ]);
    }

    $otherUser = User::factory()->create();
    $otherUser->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'TestNotification',
        'data' => ['title' => 'Notification d’un autre compte'],
    ]);

    $this->actingAs($user)
        ->get(route('accueil'))
        ->assertOk()
        ->assertSee('<summary class="notification-dropdown-trigger', false)
        ->assertSee('notification-dropdown-panel', false)
        ->assertSee('4 non lue(s)')
        ->assertSee('Notification récente 5')
        ->assertSee('Détail 5')
        ->assertSee('Notification récente 1')
        ->assertSee('Lue')
        ->assertSee('Marquer comme lue')
        ->assertDontSee('Notification ancienne')
        ->assertDontSee('Notification d’un autre compte');
});
