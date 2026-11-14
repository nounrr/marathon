<?php

use App\Models\Participant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('exige une connexion pour le profil', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

it('affiche et modifie le profil', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.notification_prefs.marketing', true);
    $this->patchJson('/api/v1/me', ['locale' => 'es', 'notification_prefs' => ['marketing' => false]])
        ->assertOk()
        ->assertJsonPath('data.locale', 'es')
        ->assertJsonPath('data.notification_prefs.marketing', false)
        ->assertJsonPath('data.notification_prefs.chat', true);
    $this->patchJson('/api/v1/me', ['locale' => 'de'])->assertUnprocessable();
});

it('bloque un compte désactivé', function () {
    Sanctum::actingAs(User::factory()->create(['is_active' => false]));

    $this->getJson('/api/v1/me')->assertForbidden();
});

it('ajoute un enfant et liste les participants', function () {
    $user = User::factory()->create();
    Participant::factory()->for($user)->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/me/participants', ['first_name' => 'Adam', 'last_name' => 'Benali', 'birth_date' => '2017-05-02', 'gender' => 'm'])
        ->assertCreated()->assertJsonPath('data.is_self', false);
    $this->postJson('/api/v1/me/participants', ['first_name' => 'Adam'])->assertUnprocessable();
    $this->getJson('/api/v1/me/participants')->assertOk()->assertJsonCount(2, 'data');
});

it('interdit de modifier le participant d\'un autre compte', function () {
    $other = Participant::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $this->patchJson("/api/v1/me/participants/{$other->ulid}", ['city' => 'Rabat'])->assertForbidden();
});

it('enregistre et supprime un jeton push', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/devices', ['token' => 'ExponentPushToken[abc]', 'platform' => 'ios'])->assertNoContent();
    $this->postJson('/api/v1/devices', ['token' => 'nimporte'])->assertUnprocessable();
    expect($user->deviceTokens()->count())->toBe(1);
    $this->deleteJson('/api/v1/devices', ['token' => 'ExponentPushToken[abc]'])->assertNoContent();
    expect($user->deviceTokens()->count())->toBe(0);
});

it('supprime le compte en anonymisant les données', function () {
    $user = User::factory()->create(['password' => 'motdepasse1', 'phone' => '+212600000000']);
    Participant::factory()->for($user)->create(['first_name' => 'Salma']);
    Sanctum::actingAs($user);

    $this->deleteJson('/api/v1/me', ['password' => 'faux'])->assertUnprocessable();
    $this->deleteJson('/api/v1/me', ['password' => 'motdepasse1'])->assertNoContent();

    $deleted = User::withTrashed()->find($user->id);
    expect($deleted->trashed())->toBeTrue()
        ->and($deleted->email)->toEndWith('@anonymized.invalid')
        ->and($deleted->phone)->toBeNull()
        ->and(Participant::withTrashed()->where('user_id', $user->id)->value('first_name'))->toBe('Anonyme');
});
