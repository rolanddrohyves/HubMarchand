<?php

use App\Models\Store;
use App\Models\StoreMessage;
use App\Models\SubscriptionPlan;
use App\Models\User;

test('merchants and super admins exchange messages in their store conversation', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create([
        'name' => 'Boutique Soleil',
        'logo_path' => 'shops/soleil.png',
    ]);
    $otherStore = Store::factory()->create(['name' => 'Boutique Confidentielle']);
    $otherStore->messages()->create([
        'body' => 'Message privé d’une autre boutique',
        'message_type' => 'user',
    ]);

    $this->actingAs($merchant)
        ->from(route('merchant-messages.index'))
        ->post(route('merchant-messages.store'), ['body' => '<script>alert(1)</script>'])
        ->assertRedirect(route('merchant-messages.index'))
        ->assertSessionHas('status');

    $this->get(route('merchant-messages.index'))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('Message privé d’une autre boutique');

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin)
        ->get(route('super-admin.messages'))
        ->assertOk()
        ->assertSee('Boutique Soleil')
        ->assertSee('Boutique Confidentielle');

    $this->get(route('super-admin.messages.show', $store))
        ->assertOk()
        ->assertSee(route('super-admin.messages.store', $store), false)
        ->assertSee('Historique des messages')
        ->assertSee('Votre réponse')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

    $this->from(route('super-admin.messages.show', $store))
        ->post(route('super-admin.messages.store', $store), ['body' => 'Votre demande est en cours de vérification.'])
        ->assertRedirect()
        ->assertSessionHas('status');

    $this->actingAs($merchant)
        ->get(route('merchant-messages.index'))
        ->assertSee('Votre demande est en cours de vérification.')
        ->assertSee('src="'.asset('storage/shops/soleil.png').'"', false)
        ->assertSee('aria-label="Administrateur"', false);

    expect($store->messages()->count())->toBe(2)
        ->and($otherStore->messages()->count())->toBe(1);
});

test('the chat bubble opens inline on merchant pages and sends without opening the message page', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create();
    $plan = SubscriptionPlan::where('name', 'Pro')->firstOrFail();
    $store->messages()->create([
        'body' => 'Bonjour depuis le support',
        'message_type' => 'user',
    ]);

    $this->actingAs($merchant)
        ->get(route('subscription.index'))
        ->assertOk()
        ->assertSee('Assistance HubMarchand')
        ->assertSee('Bonjour depuis le support')
        ->assertSee(route('merchant-messages.store'), false)
        ->assertSee('<details class="group fixed bottom-4 right-4 z-[60]"', false);

    $this->from(route('subscription.index'))
        ->post(route('merchant-messages.store'), ['body' => 'Question sur mon forfait'])
        ->assertRedirect(route('subscription.index'))
        ->assertSessionHas('chat_open');

    $this->get(route('subscription.index'))
        ->assertSee('Question sur mon forfait')
        ->assertSee('<details', false);

    expect($store->messages()->count())->toBe(2);
});

test('super admins open and reply to merchant conversations inline on any platform page', function () {
    $admin = User::factory()->create(['is_super_admin' => true]);
    $store = Store::factory()->create([
        'name' => 'Boutique Inline',
        'logo_path' => 'shops/inline.png',
    ]);
    $store->messages()->create([
        'body' => 'Question à traiter',
        'message_type' => 'user',
    ]);

    $this->actingAs($admin)
        ->get(route('super-admin.index'))
        ->assertOk()
        ->assertSee('Messages marchands')
        ->assertSee('Boutique Inline')
        ->assertSee('<details', false);

    $this->get(route('super-admin.index', [
        'chat_store' => $store->id,
        'chat_open' => 1,
    ]))
        ->assertOk()
        ->assertSee('Vue d’ensemble')
        ->assertSee('Question à traiter')
        ->assertSee(route('super-admin.messages.store', $store), false)
        ->assertSee('src="'.asset('storage/shops/inline.png').'"', false);

    $this->from(route('super-admin.index', [
        'chat_store' => $store->id,
        'chat_open' => 1,
    ]))
        ->post(route('super-admin.messages.store', $store), ['body' => 'Je vous réponds ici.'])
        ->assertRedirect(route('super-admin.index', [
            'chat_store' => $store->id,
            'chat_open' => 1,
        ]))
        ->assertSessionHas('chat_open');

    $this->get(route('super-admin.index', [
        'chat_store' => $store->id,
        'chat_open' => 1,
    ]))
        ->assertSee('Je vous réponds ici.');

    expect($store->messages()->count())->toBe(2);
});

test('only merchants and super admins can access the chat surfaces', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create();
    $delegatedAdmin = User::factory()->create(['is_platform_admin' => true]);
    $delegatedAdmin->assignedStores()->attach($store);
    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($merchant)
        ->get(route('super-admin.messages'))
        ->assertForbidden();

    $this->actingAs($delegatedAdmin)
        ->get(route('super-admin.messages'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('merchant-messages.index'))
        ->assertForbidden();
});

test('subscription reminders are created seven and one day before expiry only once', function () {
    $this->travelTo('2026-12-12 09:00:00');
    $plan = SubscriptionPlan::where('name', 'Pro')->firstOrFail();
    $sevenDayStore = Store::factory()->create([
        'status' => 'active',
        'subscription_plan_id' => $plan->id,
        'subscription_ends_at' => now()->addDays(7),
    ]);
    $oneDayStore = Store::factory()->create([
        'status' => 'active',
        'subscription_plan_id' => $plan->id,
        'subscription_ends_at' => now()->addDay(),
    ]);
    $laterStore = Store::factory()->create([
        'status' => 'active',
        'subscription_plan_id' => $plan->id,
        'subscription_ends_at' => now()->addDays(8),
    ]);
    $suspendedStore = Store::factory()->create([
        'status' => 'suspended',
        'subscription_plan_id' => $plan->id,
        'subscription_ends_at' => now()->addDay(),
    ]);

    $this->artisan('subscriptions:remind')
        ->expectsOutput('Rappels créés : 2.')
        ->assertSuccessful();

    expect($sevenDayStore->messages()->where('reminder_days', 7)->count())->toBe(1)
        ->and($oneDayStore->messages()->where('reminder_days', 1)->count())->toBe(1)
        ->and($laterStore->messages()->count())->toBe(0)
        ->and($suspendedStore->messages()->count())->toBe(0);

    expect($sevenDayStore->messages()->first()->body)->toContain('7 jours')
        ->and($oneDayStore->messages()->first()->body)->toContain('1 jour');

    $this->artisan('subscriptions:remind')
        ->expectsOutput('Rappels créés : 0.')
        ->assertSuccessful();

    expect(StoreMessage::whereIn('store_id', [$sevenDayStore->id, $oneDayStore->id])->count())->toBe(2);
    $this->travelBack();
});
