<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('users can update profile information and see it in the account menu', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('accueil'))
        ->put(route('profile.update'), [
            'name' => 'Nouveau profil',
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ]);

    $response->assertRedirect(route('accueil'))
        ->assertSessionHas('profile-status', 'Les informations du profil ont été mises à jour.');

    $updatedUser = $user->fresh();
    $profilePhotoPath = $updatedUser->profile_photo_path;

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Nouveau profil',
        'email' => $user->email,
    ]);
    expect($profilePhotoPath)->toStartWith('users/profile-photos/');
    Storage::disk('public')->assertExists($profilePhotoPath);

    $this->get(route('accueil'))
        ->assertOk()
        ->assertSee('Nouveau profil')
        ->assertSee($user->email)
        ->assertSee(asset('storage/'.$profilePhotoPath))
        ->assertSee('Modifier mes informations')
        ->assertSee('Les informations du profil ont été mises à jour.');
});

test('replacing a profile photo deletes the previous file', function () {
    Storage::fake('public');
    $oldPhotoPath = 'users/profile-photos/old-photo.jpg';
    Storage::disk('public')->put($oldPhotoPath, 'old photo');
    $user = User::factory()->create(['profile_photo_path' => $oldPhotoPath]);

    $response = $this->actingAs($user)->put(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'photo' => UploadedFile::fake()->image('new-photo.jpg'),
    ]);

    $response->assertRedirect();

    $newPhotoPath = $user->fresh()->profile_photo_path;

    expect($newPhotoPath)->not->toBe($oldPhotoPath);
    Storage::disk('public')->assertMissing($oldPhotoPath);
    Storage::disk('public')->assertExists($newPhotoPath);
});

test('profile updates reject non-image files and preserve existing information', function () {
    Storage::fake('public');
    $oldPhotoPath = 'users/profile-photos/current.jpg';
    Storage::disk('public')->put($oldPhotoPath, 'current photo');
    $user = User::factory()->create(['profile_photo_path' => $oldPhotoPath]);

    $response = $this->actingAs($user)
        ->from(route('accueil'))
        ->put(route('profile.update'), [
            'name' => 'Nom modifié',
            'email' => $user->email,
            'photo' => UploadedFile::fake()->create('document.txt', 20, 'text/plain'),
        ]);

    $response->assertRedirect(route('accueil'))
        ->assertSessionHasErrorsIn('profile', ['photo']);

    expect($user->fresh()->name)->toBe($user->name)
        ->and($user->fresh()->profile_photo_path)->toBe($oldPhotoPath);
    Storage::disk('public')->assertExists($oldPhotoPath);
});

test('profile updates reject images larger than the supported dimensions', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('accueil'))
        ->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('oversized.png', 1201, 800),
        ]);

    $response->assertRedirect(route('accueil'))
        ->assertSessionHasErrorsIn('profile', ['photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
    Storage::disk('public')->assertDirectoryEmpty('users/profile-photos');
});

test('profile updates reject images larger than two megabytes', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('accueil'))
        ->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('oversized.png')->size(2049),
        ]);

    $response->assertRedirect(route('accueil'))
        ->assertSessionHasErrorsIn('profile', ['photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
    Storage::disk('public')->assertDirectoryEmpty('users/profile-photos');
});

test('profile updates reject email addresses already used by another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $response = $this->actingAs($user)
        ->from(route('accueil'))
        ->put(route('profile.update'), [
            'name' => 'Nom modifié',
            'email' => $otherUser->email,
        ]);

    $response->assertRedirect(route('accueil'))
        ->assertSessionHasErrorsIn('profile', ['email']);

    expect($user->fresh()->name)->toBe($user->name)
        ->and($user->fresh()->email)->toBe($user->email);
});

test('guests cannot update a profile', function () {
    $this->put(route('profile.update'), [
        'name' => 'Nouveau nom',
        'email' => 'new@example.com',
    ])->assertRedirect(route('login'));
});
