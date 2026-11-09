<?php

use App\Models\SystemSetting;
use App\Models\User;

test('health endpoint reports application availability', function () {
    $this->getJson('/health')
        ->assertOk()
        ->assertJson(['status' => 'ok', 'database' => 'ok']);
});

test('payment providers are disabled by default', function () {
    expect(config('payments.enabled'))->toBeFalse()
        ->and(config('payments.default'))->toBe('manual');
});

test('configured brand colors are exposed to login and authenticated layouts', function () {
    SystemSetting::current()->update([
        'primary_color' => '#123456',
        'secondary_color' => '#654321',
        'accent_color' => '#abcdef',
    ]);

    $this->get('/login')
        ->assertOk()
        ->assertSee('--brand-primary: #123456;', false)
        ->assertSee('--brand-secondary: #654321;', false)
        ->assertSee('--brand-accent: #abcdef;', false);

    $merchant = User::factory()->create();

    $this->actingAs($merchant)
        ->get('/parametres')
        ->assertSee('data-brand-primary="#123456"', false)
        ->assertSee('data-brand-secondary="#654321"', false)
        ->assertSee('data-brand-accent="#abcdef"', false);

    $this->get('/accueil')
        ->assertSee('data-brand-primary="#123456"', false)
        ->assertSee('data-brand-secondary="#654321"', false)
        ->assertSee('data-brand-accent="#abcdef"', false);
});
