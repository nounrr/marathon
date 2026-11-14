<?php

use App\Models\Post;
use App\Models\Race;
use App\Services\PostService;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

function makePost(array $attributes = [], array $targets = [['target_type' => 'all']]): Post
{
    $post = Post::create(array_merge([
        'type' => 'news', 'title' => ['fr' => 'Titre'], 'body' => ['fr' => '<p>Texte</p>'], 'status' => 'draft',
    ], $attributes));
    $post->targets()->createMany($targets);

    return $post;
}

it('envoie une annonce programmée aux seuls inscrits du 10 km, chacun dans sa langue', function () {
    $tenK = Race::factory()->create(['name' => ['fr' => '10 km']]);
    $semi = Race::factory()->for($tenK->edition)->create();
    [$arabic, $pa] = runner(['locale' => 'ar']);
    [$french, $pf] = runner(['locale' => 'fr']);
    [$spanish, $ps] = runner(['locale' => 'es']);
    [$other, $po] = runner();
    paidOrder($arabic, $tenK, $pa);
    paidOrder($french, $tenK, $pf);
    paidOrder($spanish, $tenK, $ps);
    paidOrder($other, $semi, $po);
    foreach ([$arabic, $french, $spanish, $other] as $index => $user) {
        $user->deviceTokens()->create(['token' => "ExponentPushToken[$index]"]);
    }

    $post = makePost([
        'type' => 'alert',
        'title' => ['fr' => 'Départ avancé', 'ar' => 'تقديم موعد الانطلاق'],
        'body' => ['fr' => 'Le départ du 10 km est à 8 h.', 'ar' => 'انطلاق سباق 10 كلم على الساعة 8.'],
        'status' => 'scheduled', 'publish_at' => now()->addHour(),
    ], [['target_type' => 'race', 'target_id' => $tenK->ulid]]);

    expect(app(PostService::class)->recipientsCount($post))->toBe(3);
    $this->artisan('posts:publish-due');
    expect($post->fresh()->status)->toBe('scheduled');
    Http::assertNothingSent();

    $this->travel(61)->minutes();
    $this->artisan('posts:publish-due');

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        $messages = collect($request->data())->keyBy('to');

        return $messages->count() === 3
            && ! $messages->has('ExponentPushToken[3]')
            && $messages['ExponentPushToken[0]']['title'] === 'تقديم موعد الانطلاق'
            && $messages['ExponentPushToken[1]']['title'] === 'Départ avancé'
            && $messages['ExponentPushToken[2]']['title'] === 'Départ avancé'
            && $messages['ExponentPushToken[0]']['priority'] === 'high';
    });
    expect($post->fresh()->status)->toBe('published')
        ->and($post->fresh()->recipients_count)->toBe(3)
        ->and($post->stats()['delivered'])->toBe(3);

    Sanctum::actingAs($arabic);
    $this->getJson('/api/v1/feed', ['Accept-Language' => 'ar'])->assertOk()->assertJsonPath('data.alert.title', 'تقديم موعد الانطلاق');
    Sanctum::actingAs($other);
    $this->getJson('/api/v1/feed')->assertOk()->assertJsonPath('data.alert', null);
});

it('respecte le réglage marketing mais envoie toujours les annonces urgentes', function () {
    [$user] = runner(['notification_prefs' => ['marketing' => false]]);
    $user->deviceTokens()->create(['token' => 'ExponentPushToken[x]']);

    app(PostService::class)->publish(makePost(['type' => 'news', 'send_push' => true]));
    Http::assertNothingSent();

    app(PostService::class)->publish(makePost(['type' => 'alert']));
    Http::assertSentCount(1);
});

it('n\'envoie pas de push pour une pub sponsor par défaut', function () {
    runner();
    Queue::fake();

    app(PostService::class)->publish(makePost(['type' => 'sponsor', 'sponsor_name' => 'Atlas']));

    Queue::assertNothingPushed();
});

it('enregistre les vues et les clics d\'une pub sponsor', function () {
    $post = makePost(['type' => 'sponsor', 'sponsor_name' => 'Atlas', 'link' => 'https://example.com', 'status' => 'published', 'published_at' => now()]);
    $draft = makePost();
    [$user] = runner();

    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'viewed'])->assertUnauthorized();
    Sanctum::actingAs($user);
    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'viewed'])->assertNoContent();
    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'viewed'])->assertNoContent();
    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'clicked'])->assertNoContent();
    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'clicked'])->assertNoContent();
    $this->postJson("/api/v1/posts/{$post->ulid}/events", ['event' => 'acheté'])->assertUnprocessable();
    $this->postJson("/api/v1/posts/{$draft->ulid}/events", ['event' => 'viewed'])->assertNotFound();

    expect($post->stats())->toBe(['delivered' => 0, 'viewed' => 1, 'clicked' => 2]);
});

it('affiche au plus 2 pubs sponsors dans le fil et cache les publications expirées ou ciblées', function () {
    foreach (range(1, 3) as $i) {
        makePost(['type' => 'sponsor', 'sponsor_name' => "Sponsor $i", 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
    }
    makePost(['title' => ['fr' => 'Actu visible'], 'status' => 'published', 'published_at' => now()]);
    makePost(['title' => ['fr' => 'Actu expirée'], 'status' => 'published', 'published_at' => now()->subDay(), 'expires_at' => now()->subHour()]);
    makePost(['title' => ['fr' => 'Pour les bénévoles'], 'status' => 'published', 'published_at' => now()], [['target_type' => 'volunteers']]);
    makePost(['title' => ['fr' => 'Brouillon']]);

    $items = collect($this->getJson('/api/v1/feed', ['Accept-Language' => 'es'])->assertOk()->json('data.items'));

    expect($items->where('type', 'sponsor'))->toHaveCount(2)
        ->and($items->where('type', 'news')->pluck('title')->all())->toBe(['Actu visible']);
});

it('combine les ciblages : groupes de personnes en OU, langue et pays en filtre', function () {
    $race = Race::factory()->create();
    [$runnerFr, $p1] = runner(['locale' => 'fr', 'country' => 'MA']);
    [$runnerEn, $p2] = runner(['locale' => 'en', 'country' => 'ES']);
    paidOrder($runnerFr, $race, $p1);
    paidOrder($runnerEn, $race, $p2);
    runner(['locale' => 'en']);

    $post = makePost([], [
        ['target_type' => 'race', 'target_id' => $race->ulid],
        ['target_type' => 'locale', 'target_id' => 'en'],
        ['target_type' => 'country', 'target_id' => 'es'],
    ]);

    expect(app(PostService::class)->audience($post)->pluck('id')->all())->toBe([$runnerEn->id]);
});
