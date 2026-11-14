<?php

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Edition;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Race;
use App\Models\Registration;
use App\Models\WaitlistEntry;
use App\Services\PaymentService;
use App\Services\WaitlistService;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->edition = Edition::factory()->create();
    $this->semi = Race::factory()->for($this->edition)->create();
    $this->kids = Race::factory()->kids()->for($this->edition)->create();
    [$this->user, $this->adult] = runner();
    $this->child = Participant::factory()->child(9)->for($this->user)->create();
});

function orderPayload(array $items, array $extra = []): array
{
    return array_merge(['items' => $items, 'accept_terms' => true], $extra);
}

it('inscrit un parent au semi et son enfant au 800 m dans un seul panier', function () {
    Sanctum::actingAs($this->user);

    $response = $this->postJson('/api/v1/orders', orderPayload([
        ['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid, 'tshirt_size' => 'M', 'target_time' => '1:45:00'],
        ['race_id' => $this->kids->ulid, 'participant_id' => $this->child->ulid, 'parental_consent' => true, 'parental_consent_name' => 'Salma Benali'],
    ]))->assertCreated()
        ->assertJsonPath('data.status', 'pending_payment')
        ->assertJsonPath('data.total_cents', 30000)
        ->assertJsonCount(2, 'data.registrations');

    expect($this->semi->remainingPlaces())->toBe(99)
        ->and($response->json('data.registrations.0.qr_token'))->toBeNull();
});

it('exige une connexion et valide le panier', function () {
    $this->postJson('/api/v1/orders', [])->assertUnauthorized();
    Sanctum::actingAs($this->user);
    $this->postJson('/api/v1/orders', ['items' => []])->assertUnprocessable()->assertJsonValidationErrors(['items', 'accept_terms']);
});

it('contrôle l\'âge côté serveur et l\'autorisation parentale', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/orders', orderPayload([
        ['race_id' => $this->semi->ulid, 'participant_id' => $this->child->ulid, 'parental_consent' => true, 'parental_consent_name' => 'X'],
    ]))->assertUnprocessable()->assertJsonValidationErrors('items.0.participant_id');

    $this->postJson('/api/v1/orders', orderPayload([
        ['race_id' => $this->kids->ulid, 'participant_id' => $this->child->ulid],
    ]))->assertUnprocessable()->assertJsonValidationErrors('items.0.parental_consent');
});

it('refuse le participant d\'un autre compte', function () {
    $stranger = Participant::factory()->create();
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $stranger->ulid]]))
        ->assertUnprocessable()->assertJsonValidationErrors('items.0.participant_id');
});

it('refuse une double inscription et une course fermée', function () {
    Sanctum::actingAs($this->user);
    $item = [['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid]];

    $this->postJson('/api/v1/orders', orderPayload($item))->assertCreated();
    $this->postJson('/api/v1/orders', orderPayload($item))->assertUnprocessable()->assertJsonValidationErrors('items.0.participant_id');

    $this->semi->update(['registration_closes_at' => now()->subDay()]);
    [$other, $participant] = runner();
    Sanctum::actingAs($other);
    $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $participant->ulid]]))
        ->assertUnprocessable()->assertJsonValidationErrors('items.0.race_id');
});

it('applique un code promo limité à une course', function () {
    PromoCode::create(['code' => 'SEMI50', 'type' => 'percent', 'value' => 50, 'race_ids' => [$this->semi->id]]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/orders', orderPayload([
        ['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid],
        ['race_id' => $this->kids->ulid, 'participant_id' => $this->child->ulid, 'parental_consent' => true, 'parental_consent_name' => 'Salma'],
    ], ['promo_code' => 'semi50']))->assertCreated()
        ->assertJsonPath('data.discount_cents', 12500)
        ->assertJsonPath('data.total_cents', 17500);

    [$other, $participant] = runner();
    Sanctum::actingAs($other);
    $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $participant->ulid]], ['promo_code' => 'FAUX']))
        ->assertUnprocessable()->assertJsonValidationErrors('promo_code');
});

it('ajoute le prix des options payantes', function () {
    $this->semi->update(['options' => [['key' => 'medal', 'name' => ['fr' => 'Gravure de la médaille'], 'price_cents' => 3000]]]);
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid, 'options' => ['medal']]]))
        ->assertCreated()->assertJsonPath('data.total_cents', 28000);
});

it('libère les places d\'un paiement abandonné après 20 minutes et propose la liste d\'attente', function () {
    $this->semi->update(['capacity' => 1]);
    Sanctum::actingAs($this->user);
    $orderId = $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid]]))
        ->assertCreated()->json('data.id');

    [$second, $participant] = runner();
    Sanctum::actingAs($second);
    $payload = orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $participant->ulid]]);
    $this->postJson('/api/v1/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('items.0.race_id');
    $this->getJson("/api/v1/races/{$this->semi->ulid}")->assertJsonPath('data.is_full', true);
    $this->postJson("/api/v1/races/{$this->semi->ulid}/waitlist", ['participant_id' => $participant->ulid])
        ->assertCreated()->assertJsonPath('data.status', 'waiting');

    $this->travel(21)->minutes();
    $this->artisan('orders:release-expired')->assertSuccessful();

    expect(Order::firstWhere('ulid', $orderId)->status)->toBe(OrderStatus::Expired)
        ->and(Registration::first()->status)->toBe(RegistrationStatus::Cancelled)
        ->and(WaitlistEntry::first()->status)->toBe('notified');

    // La place libérée est réservée 48 heures à la première personne de la liste.
    [$third, $thirdParticipant] = runner();
    Sanctum::actingAs($third);
    $this->postJson('/api/v1/orders', orderPayload([['race_id' => $this->semi->ulid, 'participant_id' => $thirdParticipant->ulid]]))
        ->assertUnprocessable();
    Sanctum::actingAs($second);
    $this->postJson('/api/v1/orders', $payload)->assertCreated();
});

it('passe à la personne suivante quand les 48 heures sont écoulées', function () {
    $this->semi->update(['capacity' => 1]);
    paidOrder($this->user, $this->semi, $this->adult);
    [$a, $pa] = runner();
    [$b, $pb] = runner();
    $waitlist = app(WaitlistService::class);
    $first = $waitlist->join($a, $this->semi, $pa);
    $second = $waitlist->join($b, $this->semi, $pb);

    $payment = Payment::first();
    app(PaymentService::class)->refund($payment, admin(), manual: true);
    expect($first->fresh()->status)->toBe('notified')->and($second->fresh()->status)->toBe('waiting');

    $this->travel(49)->hours();
    $this->artisan('waitlist:process')->assertSuccessful();
    expect($first->fresh()->status)->toBe('expired')->and($second->fresh()->status)->toBe('notified');
});

it('interdit de voir le panier d\'un autre compte', function () {
    $order = paidOrder($this->user, $this->semi, $this->adult);
    Sanctum::actingAs(runner()[0]);

    $this->getJson("/api/v1/orders/{$order->ulid}")->assertForbidden();
    $this->postJson("/api/v1/orders/{$order->ulid}/checkout")->assertForbidden();
});
