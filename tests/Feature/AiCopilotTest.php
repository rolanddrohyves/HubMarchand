<?php

use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Store;
use App\Models\SubscriptionPlan;
use App\Models\User;

test('copilot dashboard shows stock recommendations and is isolated by store', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create(['name' => 'Premium', 'ai_included' => true, 'is_active' => true]);
    $store->update(['subscription_plan_id' => $plan->id]);
    Product::factory()->create(['store_id' => $store->id, 'name' => 'Produit local', 'stock_quantity' => 2, 'minimum_stock' => 5]);
    $otherProduct = Product::factory()->create(['name' => 'Produit autre boutique']);

    $response = $this->actingAs($user)->get('/copilot');

    $response->assertOk()->assertSee('Produit local')->assertDontSee('Produit autre boutique');
});

test('copilot generates product content and faq responses', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create(['name' => 'Premium', 'ai_included' => true, 'is_active' => true]);
    $store->update(['subscription_plan_id' => $plan->id]);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'T-shirt noir', 'category' => 'Mode']);

    $this->actingAs($user)->post('/copilot/contenu', ['product_id' => $product->id, 'tone' => 'vendeur'])
        ->assertRedirect()->assertSessionHas('generated_content');

    $this->actingAs($user)->get('/copilot')
        ->assertOk()
        ->assertSee('Proposition de l’assistant')
        ->assertSee('Texte pour les moteurs de recherche');

    $this->actingAs($user)->from('/copilot')
        ->post('/copilot/faq', ['question' => 'Quels produits sont disponibles ?'])
        ->assertRedirect()
        ->assertSessionHas('faq_question', 'Quels produits sont disponibles ?')
        ->assertSessionHas('faq_response');

    $this->actingAs($user)->get('/copilot')
        ->assertOk()
        ->assertSee('Quels produits sont disponibles ?')
        ->assertSee('Produits disponibles :');

    expect($store->messages()->count())->toBe(0);
});

test('copilot forwards unanswered questions to admins and lets them reply later', function () {
    $merchant = User::factory()->create();
    $store = Store::factory()->for($merchant)->create(['name' => 'Boutique Soleil']);
    $plan = SubscriptionPlan::create(['name' => 'Premium', 'ai_included' => true, 'is_active' => true]);
    $store->update(['subscription_plan_id' => $plan->id]);
    $question = 'Pouvez-vous m’aider à choisir une offre commerciale ?';

    $this->actingAs($merchant)
        ->from('/copilot')
        ->post('/copilot/faq', ['question' => $question])
        ->assertRedirect('/copilot')
        ->assertSessionHas('faq_question', $question)
        ->assertSessionHas('faq_response', fn (string $response): bool => str_contains($response, 'transmise à l’équipe HubMarchand'))
        ->assertSessionHas('chat_open', true);

    $this->get('/copilot')
        ->assertOk()
        ->assertSee($question);

    $message = $store->messages()->firstOrFail();
    expect($message->body)->toBe($question)
        ->and($message->sender_id)->toBe($merchant->id)
        ->and($message->message_type)->toBe('user');

    $admin = User::factory()->create(['is_super_admin' => true]);
    $this->actingAs($admin)
        ->get(route('super-admin.messages'))
        ->assertOk()
        ->assertSee('Boutique Soleil')
        ->assertSee($question);

    $this->from(route('super-admin.messages.show', $store))
        ->post(route('super-admin.messages.store', $store), [
            'body' => 'Je vous conseille de mettre ce produit en avant cette semaine.',
        ])
        ->assertRedirect();

    $this->actingAs($merchant)
        ->get('/copilot')
        ->assertOk()
        ->assertSee('Je vous conseille de mettre ce produit en avant cette semaine.');
});

test('copilot cannot prepare a relance for another store order', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create(['name' => 'Premium', 'ai_included' => true, 'is_active' => true]);
    $store->update(['subscription_plan_id' => $plan->id]);
    $order = SalesOrder::factory()->create();

    $this->actingAs($user)->post("/copilot/paniers/{$order->id}/relance")->assertNotFound();
});

test('free plans cannot access the copilot module', function () {
    $user = User::factory()->create();
    $store = Store::factory()->create(['user_id' => $user->id]);
    $plan = SubscriptionPlan::create(['name' => 'Gratuit', 'ai_included' => false, 'is_active' => true]);
    $store->update(['subscription_plan_id' => $plan->id]);

    $this->actingAs($user)
        ->get('/copilot')
        ->assertRedirect('/accueil')
        ->assertSessionHas('error');
});
