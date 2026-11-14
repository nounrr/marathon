<?php

use App\Enums\Role;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Race;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Aucun appel réseau réel pendant les tests (Expo Push).
        Http::preventStrayRequests();
        Http::fake(['exp.host/*' => Http::response(['data' => []])]);
        Mail::fake();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
    })
    ->in('Feature');

/**
 * Compte coureur avec son participant adulte.
 *
 * @return array{User, Participant}
 */
function runner(array $user = [], array $participant = []): array
{
    $account = User::factory()->create($user);
    $account->assignRole(Role::Runner->value);

    return [$account, Participant::factory()->for($account)->create($participant)];
}

function admin(): User
{
    return User::factory()->create()->assignRole(Role::Admin->value);
}

/**
 * Panier payé (en espèces) pour un participant.
 */
function paidOrder(User $user, Race $race, Participant $participant, array $item = []): Order
{
    $order = app(OrderService::class)->create($user, ['items' => [array_merge([
        'race_id' => $race->ulid,
        'participant_id' => $participant->ulid,
    ], $item)]]);
    app(PaymentService::class)->payCash($order, 'TEST', admin());

    return $order->fresh('registrations');
}
