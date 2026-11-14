<?php

it('répond au ping en français par défaut', function () {
    $this->getJson('/api/v1/ping', ['Accept-Language' => ''])
        ->assertOk()
        ->assertHeader('Content-Language', 'fr')
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('locale', 'fr');
});

it('suit le header Accept-Language pour les 5 langues', function (string $locale) {
    $this->getJson('/api/v1/ping', ['Accept-Language' => $locale])
        ->assertOk()
        ->assertJsonPath('locale', $locale)
        ->assertJsonPath('message', trans('app.ping', [], $locale));
})->with(['fr', 'ar', 'ary', 'en', 'es']);

it('revient au français pour une langue inconnue', function () {
    $this->getJson('/api/v1/ping', ['Accept-Language' => 'de-DE'])
        ->assertOk()
        ->assertJsonPath('locale', 'fr');
});

it('expose la configuration publique', function () {
    $this->getJson('/api/v1/config')
        ->assertOk()
        ->assertJsonPath('data.locales', ['fr', 'ar', 'ary', 'en', 'es'])
        ->assertJsonPath('data.rtl_locales', ['ar', 'ary'])
        ->assertJsonPath('data.currency', 'MAD')
        ->assertJsonPath('data.timezone', 'Africa/Casablanca');
});

it('renvoie les erreurs API en JSON', function () {
    $this->get('/api/v1/inconnu')->assertNotFound()->assertJsonStructure(['message']);
});
