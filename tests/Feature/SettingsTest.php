<?php

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('authenticated user can view boutique settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/parametres');

    $response->assertOk();
    $response->assertSee('Paramètres de la boutique');
    $response->assertSee($user->currentStore()->name);
    $this->assertDatabaseHas('stores', [
        'user_id' => $user->id,
        'email' => $user->email,
    ]);
});

test('settings and team member forms stay separate and the add form opens in a modal', function () {
    $user = User::factory()->create();
    $member = User::factory()->create([
        'store_id' => $user->currentStore()->id,
        'role' => 'seller',
    ]);

    $response = $this->actingAs($user)->get('/parametres');
    $document = new DOMDocument;
    $previousLibxmlSetting = libxml_use_internal_errors(true);

    try {
        $document->loadHTML($response->getContent());
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);
    }

    $xpath = new DOMXPath($document);
    $saveButton = $xpath->query('//*[@id="save-settings"]')->item(0);
    $taxRateInput = $xpath->query('//input[@name="tax_rate"]')->item(0);
    $settingsForm = $xpath->query('//*[@id="store-settings-form"]')->item(0);
    $roleForm = $xpath->query('//form[@data-modal-key="member-role-'.$member->id.'"]')->item(0);
    $teamMemberForm = $xpath->query('//*[@id="team-member-form"]')->item(0);
    $removeMemberForm = $xpath->query('//form[@id="remove-member-'.$member->id.'"]')->item(0);

    $this->assertNotNull($saveButton);
    $this->assertNotNull($taxRateInput);
    $this->assertNotNull($settingsForm);
    $this->assertNotNull($roleForm);
    $this->assertNotNull($teamMemberForm);
    $this->assertNotNull($removeMemberForm);
    expect($xpath->query('ancestor::form[@id="store-settings-form"]', $saveButton)->length)->toBe(1)
        ->and($xpath->query('ancestor::form[@id="store-settings-form"]', $taxRateInput)->length)->toBe(1)
        ->and($xpath->query('ancestor::form[@id="store-settings-form"]', $removeMemberForm)->length)->toBe(0)
        ->and($xpath->query('ancestor::form[@id="store-settings-form"]', $teamMemberForm)->length)->toBe(0)
        ->and($settingsForm->getAttribute('data-modal-title'))->toBe('Modifier les paramètres de la boutique')
        ->and($roleForm->getAttribute('data-modal-trigger'))->toBe('Modifier le rôle')
        ->and($removeMemberForm->getAttribute('data-modal-trigger'))->toBe('Retirer')
        ->and($teamMemberForm->getAttribute('data-modal-title'))->toBe('Ajouter un membre à l’équipe');
});

test('maintenance mode blocks merchants but keeps super admin access', function () {
    $merchant = User::factory()->create();
    $admin = User::factory()->create(['is_super_admin' => true]);
    SystemSetting::current()->update(['maintenance_mode' => true]);

    $this->actingAs($merchant)->get('/accueil')
        ->assertStatus(503)
        ->assertSee('Maintenance en cours');
    $this->actingAs($admin)->get('/super-admin/parametres')->assertOk();
});

test('maintenance mode keeps login accessible', function () {
    SystemSetting::current()->update(['maintenance_mode' => true]);

    $this->get('/login')->assertOk();
});

test('authenticated user can update boutique settings', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put('/parametres', [
        'name' => 'Boutique Rolan',
        'email' => 'boutique@example.com',
        'description' => 'Une boutique de démonstration.',
        'phone' => '+33 1 00 00 00 00',
        'website' => 'https://boutique.example.com',
        'address' => '1 rue du Commerce',
        'country' => 'SN',
        'currency' => 'XOF',
        'timezone' => 'Pacific/Kiritimati',
        'date_format' => 'd/m/Y',
        'tax_id' => 'SN-DKR-2026-A-12345',
        'invoice_prefix' => 'FAC',
        'tax_rate' => 18,
    ]);

    $response->assertRedirect('/parametres');
    $response->assertSessionHas('status');
    $this->assertDatabaseHas('stores', [
        'user_id' => $user->id,
        'name' => 'Boutique Rolan',
        'website' => 'https://boutique.example.com',
        'tax_id' => 'SN-DKR-2026-A-12345',
        'invoice_prefix' => 'FAC',
        'tax_rate' => 18,
        'timezone' => 'Pacific/Kiritimati',
    ]);
});

test('authenticated user cannot configure an invalid timezone', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/parametres', [
        'name' => 'Boutique Rolan',
        'email' => $user->email,
        'country' => 'SN',
        'currency' => 'XOF',
        'timezone' => 'Ville/Personnalisee',
        'date_format' => 'd/m/Y',
    ])->assertSessionHasErrors('timezone');
});

test('authenticated user can upload a boutique logo', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put('/parametres', [
        'name' => 'Boutique Rolan',
        'email' => $user->email,
        'country' => 'SN',
        'currency' => 'XOF',
        'timezone' => 'Africa/Dakar',
        'date_format' => 'd/m/Y',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);

    $response->assertRedirect('/parametres');
    $store = $user->fresh()->store;

    expect($store->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($store->logo_path);
});

test('authenticated user can configure payment methods and marketplace modules', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->put('/parametres', [
        'name' => 'Boutique Rolan',
        'email' => $user->email,
        'country' => 'SN',
        'currency' => 'XOF',
        'timezone' => 'Africa/Dakar',
        'date_format' => 'd/m/Y',
        'payment_methods' => ['mobile_money', 'cash'],
        'enabled_modules' => ['stock', 'pos'],
    ]);

    $response->assertRedirect('/parametres');
    expect($user->fresh()->store->payment_methods)->toBe(['mobile_money', 'cash'])
        ->and($user->fresh()->store->enabled_modules)->toBe(['stock', 'pos']);
});

test('authenticated user can disable every marketplace module', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/parametres', [
        'name' => 'Boutique Rolan',
        'email' => $user->email,
        'country' => 'SN',
        'currency' => 'XOF',
        'timezone' => 'Africa/Dakar',
        'date_format' => 'd/m/Y',
        'payment_methods' => ['cash'],
    ])->assertRedirect('/parametres');

    expect($user->fresh()->store->enabled_modules)->toBe([]);
});

test('authenticated user can add and remove a team member', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/parametres/equipe', [
        'name' => 'Vendeur Boutique',
        'email' => 'vendeur@example.com',
        'password' => 'password123',
        'role' => 'seller',
    ]);

    $response->assertRedirect();
    $member = User::query()->where('email', 'vendeur@example.com')->firstOrFail();
    expect($member->store_id)->toBe($user->fresh()->store->id)
        ->and($member->role)->toBe('seller');

    $this->actingAs($user)->delete("/parametres/equipe/{$member->id}")->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $member->id]);
});
