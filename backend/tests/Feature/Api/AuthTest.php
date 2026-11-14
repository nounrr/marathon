<?php

use App\Mail\AppMail;
use App\Models\OtpCode;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Mail::fake();
});

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Salma',
        'last_name' => 'Benali',
        'email' => 'salma@example.com',
        'password' => 'motdepasse1',
        'locale' => 'ar',
        'accept_terms' => true,
    ], $overrides);
}

it('crée un compte coureur avec son participant et envoie un code', function () {
    $response = $this->postJson('/api/v1/auth/register', registerPayload())
        ->assertCreated()
        ->assertJsonStructure(['token', 'data' => ['id', 'email', 'roles']])
        ->assertJsonPath('data.locale', 'ar')
        ->assertJsonPath('data.roles', ['runner']);

    $user = User::firstWhere('email', 'salma@example.com');
    expect($user->participants()->where('is_self', true)->count())->toBe(1)
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($response->json('token'))->toBeString();
    Mail::assertQueued(AppMail::class, fn (AppMail $mail) => $mail->type === 'otp');
});

it('refuse une inscription invalide', function () {
    User::factory()->create(['email' => 'salma@example.com']);

    $this->postJson('/api/v1/auth/register', registerPayload(['password' => 'court', 'accept_terms' => false]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'accept_terms']);
});

it('connecte un compte et refuse un mauvais mot de passe', function () {
    User::factory()->create(['email' => 'a@example.com', 'password' => 'motdepasse1']);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'faux'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->postJson('/api/v1/auth/login', ['email' => 'A@example.com', 'password' => 'motdepasse1'])
        ->assertOk()->assertJsonStructure(['token']);
});

it('refuse la connexion à un compte désactivé', function () {
    User::factory()->create(['email' => 'a@example.com', 'password' => 'motdepasse1', 'is_active' => false]);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'motdepasse1'])
        ->assertUnprocessable();
});

it('déconnecte en supprimant le jeton', function () {
    $user = User::factory()->create();
    $token = $user->createToken('mobile')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});

it('vérifie l\'email avec le code à 6 chiffres', function () {
    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);
    OtpCode::create(['identifier' => $user->email, 'channel' => 'email', 'purpose' => 'verify', 'code_hash' => Hash::make('123456'), 'expires_at' => now()->addMinutes(5)]);

    $this->postJson('/api/v1/auth/otp/verify', ['channel' => 'email', 'code' => '000000'])->assertUnprocessable();
    $this->postJson('/api/v1/auth/otp/verify', ['channel' => 'email', 'code' => '123456'])
        ->assertOk()->assertJsonPath('data.email_verified', true);
});

it('refuse un code expiré et exige une connexion', function () {
    $this->postJson('/api/v1/auth/otp/send', ['channel' => 'email'])->assertUnauthorized();

    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);
    OtpCode::create(['identifier' => $user->email, 'channel' => 'email', 'purpose' => 'verify', 'code_hash' => Hash::make('123456'), 'expires_at' => now()->subMinute()]);

    $this->postJson('/api/v1/auth/otp/verify', ['channel' => 'email', 'code' => '123456'])->assertUnprocessable();
});

it('réinitialise le mot de passe avec un code', function () {
    $user = User::factory()->create(['email' => 'a@example.com']);

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'a@example.com'])->assertOk();
    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'inconnu@example.com'])->assertOk();
    Mail::assertQueuedCount(1);

    OtpCode::query()->update(['code_hash' => Hash::make('654321')]);

    $this->postJson('/api/v1/auth/password/reset', ['email' => 'a@example.com', 'code' => '111111', 'password' => 'nouveaupass1'])
        ->assertUnprocessable();
    $this->postJson('/api/v1/auth/password/reset', ['email' => 'a@example.com', 'code' => '654321', 'password' => 'nouveaupass1'])
        ->assertOk();
    expect(Hash::check('nouveaupass1', $user->fresh()->password))->toBeTrue();
});
