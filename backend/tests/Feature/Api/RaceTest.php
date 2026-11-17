<?php

use App\Models\Edition;
use App\Models\PromoCode;
use App\Models\Race;
use Laravel\Sanctum\Sanctum;

it('liste les courses de l\'édition en cours avec le prix de la période et les places', function () {
    $edition = Edition::factory()->create();
    $race = Race::factory()->for($edition)->create(['capacity' => 10]);
    $race->prices()->delete();
    $race->prices()->createMany([
        ['label' => 'Early bird', 'amount_cents' => 20000, 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subDay()],
        ['label' => 'Normal', 'amount_cents' => 25000, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()],
    ]);
    Race::factory()->for(Edition::factory()->create(['is_current' => false]))->create();
    [$user, $participant] = runner();
    paidOrder($user, $race, $participant);

    $this->getJson('/api/v1/races', ['Accept-Language' => 'ar'])
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'نصف الماراثون')
        ->assertJsonPath('data.0.price.label', 'Normal')
        ->assertJsonPath('data.0.price.amount_cents', 25000)
        ->assertJsonPath('data.0.remaining', 9)
        ->assertJsonPath('data.0.is_full', false);

    $this->getJson("/api/v1/races/{$race->ulid}")->assertOk()->assertJsonPath('data.id', $race->ulid);
    $this->getJson('/api/v1/races/inconnue')->assertNotFound();
    $this->getJson('/api/v1/editions/current')->assertOk()->assertJsonPath('data.id', $edition->ulid);
});

it('affiche le nom en français quand la langue demandée manque', function () {
    Race::factory()->create(['name' => ['fr' => 'Dix kilomètres']]);

    $this->getJson('/api/v1/races', ['Accept-Language' => 'es'])->assertJsonPath('data.0.name', 'Dix kilomètres');
});

it('vérifie un code promo', function () {
    $race = Race::factory()->create();
    PromoCode::create(['code' => 'TANGER10', 'type' => 'percent', 'value' => 10]);
    PromoCode::create(['code' => 'FINI', 'type' => 'fixed', 'value' => 1000, 'ends_at' => now()->subDay()]);

    $this->postJson('/api/v1/promo-codes/check', ['code' => 'TANGER10'])->assertUnauthorized();
    Sanctum::actingAs(runner()[0]);
    $this->postJson('/api/v1/promo-codes/check', ['code' => 'tanger10', 'race_ids' => [$race->ulid]])
        ->assertOk()->assertJsonPath('data.value', 10);
    $this->postJson('/api/v1/promo-codes/check', ['code' => 'FINI'])->assertUnprocessable();
    $this->postJson('/api/v1/promo-codes/check', [])->assertUnprocessable();
});

it('renvoie la photo de la course choisie par l\'admin', function () {
    $race = Race::factory()->create(['image_path' => 'races/semi.jpg']);
    Race::factory()->for($race->edition)->create();

    $images = collect($this->getJson('/api/v1/races')->assertOk()->json('data'))->pluck('image_url', 'id');

    expect($images[$race->ulid])->toEndWith('/storage/races/semi.jpg')
        ->and($images->filter()->count())->toBe(1);
});
