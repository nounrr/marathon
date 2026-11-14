<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
    ]);

    // Les tests tournent avec le diffuseur « null » : on recharge les canaux
    // sur le diffuseur Reverb pour tester la vraie autorisation.
    require base_path('routes/channels.php');
});

it('refuse un canal privé sans jeton', function () {
    $this->postJson('/api/v1/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => 'private-user.x',
    ])->assertUnauthorized();
});

it('autorise un compte sur son propre canal', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => 'private-user.'.$user->ulid,
    ])->assertOk()->assertJsonStructure(['auth']);
});

it('refuse le canal d\'un autre compte', function () {
    $other = User::factory()->create();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/broadcasting/auth', [
        'socket_id' => '1234.5678',
        'channel_name' => 'private-user.'.$other->ulid,
    ])->assertForbidden();
});
