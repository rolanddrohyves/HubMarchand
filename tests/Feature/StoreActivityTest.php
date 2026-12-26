<?php

use App\Models\Store;
use App\Models\StoreActivityLog;
use App\Models\StoreActivitySession;
use App\Models\User;
use Illuminate\Support\Carbon;

test('records a store user login and explicit logout with the session identity', function () {
    $user = User::factory()->create(['email' => 'owner@example.test']);
    $store = Store::factory()->create([
        'user_id' => $user->id,
        'status' => 'active',
    ]);

    $loginResponse = $this->post(route('login.post'), [
        'email' => $user->email,
        'password' => 'password',
    ]);
    $loginResponse->assertRedirect(route('accueil'));
    $sessionCookie = $loginResponse->getCookie(config('session.cookie'));
    expect($sessionCookie)->not->toBeNull();
    $this->withCookie(config('session.cookie'), $sessionCookie->getValue());

    $this->assertDatabaseHas('store_activity_logs', [
        'store_id' => $store->id,
        'user_id' => $user->id,
        'user_name' => $user->name,
        'action' => 'auth.login',
        'user_role' => 'Propriétaire',
    ]);

    $this->post(route('logout.post'))->assertRedirect(route('login'));

    $this->assertDatabaseHas('store_activity_logs', [
        'store_id' => $store->id,
        'user_id' => $user->id,
        'action' => 'auth.logout',
        'description' => 'Déconnexion explicite',
    ]);
    $session = StoreActivitySession::query()->where('user_id', $user->id)->sole();

    expect($session->end_reason)->toBe('explicit_logout');
    expect($session->ended_at)->not->toBeNull();
});

test('records successful store operations but not validation failures', function () {
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('settings.team.store'), [
            'name' => 'Awa Employée',
            'email' => 'awa@example.test',
            'password' => 'password123',
            'role' => 'stock_manager',
        ])
        ->assertSessionHas('status', 'Membre ajouté à l’équipe.');

    $this->assertDatabaseHas('users', [
        'email' => 'awa@example.test',
        'store_id' => $store->id,
    ]);
    $this->assertDatabaseHas('store_activity_logs', [
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'action' => 'settings.team.store',
        'description' => 'Membre ajouté à l’équipe',
    ]);

    $this->actingAs($owner)
        ->post(route('settings.team.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'password', 'role']);

    $this->assertDatabaseCount('store_activity_logs', 1);
});

test('shows activity for only the selected store and downloads that store report', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $firstOwner = User::factory()->create();
    $firstStore = Store::factory()->create(['user_id' => $firstOwner->id, 'name' => 'Boutique Alpha']);
    $secondOwner = User::factory()->create();
    $secondStore = Store::factory()->create(['user_id' => $secondOwner->id, 'name' => 'Boutique Beta']);
    $periodStart = now()->subDays(7)->toDateString();
    $periodEnd = now()->toDateString();

    foreach ([
        [$firstStore, $firstOwner, 'Action Boutique Alpha'],
        [$secondStore, $secondOwner, 'Action Boutique Beta'],
    ] as [$store, $owner, $description]) {
        StoreActivityLog::query()->create([
            'store_id' => $store->id,
            'user_id' => $owner->id,
            'user_name' => $owner->name,
            'user_email' => $owner->email,
            'user_role' => 'Propriétaire',
            'action' => 'inventory.products.store',
            'description' => $description,
            'occurred_at' => now(),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('super-admin.activity', [
            'store_id' => $firstStore->id,
            'from' => $periodStart,
            'to' => $periodEnd,
        ]))
        ->assertOk()
        ->assertSee('Boutique Alpha')
        ->assertSee('Action Boutique Alpha')
        ->assertDontSee('Action Boutique Beta')
        ->assertViewHas('activityLogs', fn ($activityLogs): bool => $activityLogs->total() === 1);

    $this->actingAs($admin)
        ->get(route('super-admin.activity.pdf', [
            'store' => $firstStore->id,
            'from' => $periodStart,
            'to' => $periodEnd,
        ]))
        ->assertDownload('rapport-activite-boutique-alpha-'.$periodStart.'-'.$periodEnd.'.pdf');
});

test('reports an estimated session end after the configured inactivity timeout', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id, 'name' => 'Boutique Session']);
    $this->travelTo(Carbon::parse('2026-12-26 12:01:00', 'UTC'));
    StoreActivitySession::query()->create([
        'store_id' => $store->id,
        'user_id' => $owner->id,
        'user_name' => $owner->name,
        'user_email' => $owner->email,
        'user_role' => 'Propriétaire',
        'session_reference' => hash('sha256', 'session-session-timeout'),
        'start_type' => 'login',
        'started_at' => Carbon::parse('2026-12-26 08:00:00', 'UTC'),
        'last_activity_at' => Carbon::parse('2026-12-26 09:00:00', 'UTC'),
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.activity', [
            'store_id' => $store->id,
            'from' => '2026-12-26',
            'to' => '2026-12-26',
        ]))
        ->assertOk()
        ->assertSee('Expiration estimée')
        ->assertSee('26/12/2026 11:00:00');
});

test('does not let a delegated platform admin access activity reports', function () {
    $admin = User::factory()->create(['is_platform_admin' => true]);
    $owner = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $owner->id]);
    $admin->assignedStores()->attach($store);

    $this->actingAs($admin)
        ->get(route('super-admin.index'))
        ->assertOk()
        ->assertDontSee('Activité des boutiques');

    $this->actingAs($admin)
        ->get(route('super-admin.activity'))
        ->assertForbidden();
});
