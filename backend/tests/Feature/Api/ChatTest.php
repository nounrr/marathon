<?php

use App\Enums\Role;
use App\Jobs\SendPushJob;
use App\Models\BannedWord;
use App\Models\ChatChannel;
use App\Models\Edition;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\Race;
use App\Models\User;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\Push\ExpoPushClient;
use App\Services\VolunteerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->edition = Edition::factory()->create();
    $shift = VolunteerShift::create(['edition_id' => $this->edition->id, 'name' => ['fr' => 'Course'], 'starts_at' => now()->addMonth(), 'ends_at' => now()->addMonth()->addHours(6)]);
    $service = app(VolunteerService::class);
    $make = function (string $name) use ($shift, $service) {
        $group = VolunteerGroup::create(['edition_id' => $this->edition->id, 'shift_id' => $shift->id, 'name' => $name]);
        $profiles = collect(['lead', 'member'])->mapWithKeys(function (string $role) use ($group, $service) {
            $user = User::factory()->create()->assignRole(Role::Volunteer->value);
            $profile = VolunteerProfile::create(['user_id' => $user->id, 'edition_id' => $this->edition->id, 'status' => 'approved', 'languages' => ['fr']]);
            $service->addMember($group, $profile, $role);

            return [$role => $user];
        });

        return [$group, $profiles['lead'], $profiles['member']];
    };
    [$this->groupA, $this->leadA, $this->memberA] = $make('Groupe A');
    [$this->groupB, $this->leadB, $this->memberB] = $make('Groupe B');
    $this->channelA = $this->groupA->channel;
    $this->channelB = $this->groupB->channel;
    $this->general = ChatChannel::create(['type' => 'public', 'name' => ['fr' => 'Général']]);
});

it('crée automatiquement le salon privé de chaque groupe et de chaque course', function () {
    $race = Race::factory()->for($this->edition)->create();

    expect($this->channelA->type)->toBe('group')
        ->and(ChatChannel::where('race_id', $race->id)->where('type', 'race')->exists())->toBeTrue();
});

it('interdit à un bénévole du groupe A de lire ou d\'écrire dans le chat du groupe B', function () {
    Sanctum::actingAs($this->memberA);

    $this->getJson("/api/v1/chat/channels/{$this->channelB->ulid}/messages")->assertForbidden();
    $this->postJson("/api/v1/chat/channels/{$this->channelB->ulid}/messages", ['body' => 'Bonjour'])->assertForbidden();
    $this->postJson("/api/v1/chat/channels/{$this->channelB->ulid}/read")->assertForbidden();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Bonjour'])->assertCreated();

    $ids = collect($this->getJson('/api/v1/chat/channels')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->channelA->ulid, $this->general->ulid)->not->toContain($this->channelB->ulid);
});

it('refuse aussi le canal temps réel Reverb du groupe B', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => 'a']);
    require base_path('routes/channels.php');
    Sanctum::actingAs($this->memberA);
    $auth = fn (string $name) => $this->postJson('/api/v1/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => $name]);

    $auth("private-chat.{$this->channelA->ulid}")->assertOk();
    $auth("private-group.{$this->groupA->ulid}")->assertOk();
    $auth("private-chat.{$this->channelB->ulid}")->assertForbidden();
    $auth("private-group.{$this->groupB->ulid}")->assertForbidden();
});

it('envoie un message urgent en push prioritaire même si le salon est en sourdine', function () {
    Sanctum::actingAs($this->memberA);
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/mute", ['hours' => 24])->assertNoContent();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Urgent ?', 'is_urgent' => true])->assertForbidden();

    Queue::fake();
    Sanctum::actingAs($this->leadA);
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Message normal'])->assertCreated();
    Queue::assertNotPushed(SendPushJob::class, fn (SendPushJob $job) => in_array($this->memberA->id, $job->userIds, true));

    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Rassemblement immédiat', 'is_urgent' => true])
        ->assertCreated()->assertJsonPath('data.is_urgent', true);
    Queue::assertPushed(SendPushJob::class, fn (SendPushJob $job) => $job->category === 'urgent' && $job->userIds === [$this->memberA->id]);
});

it('ne coupe jamais une notification urgente, même si le chat est désactivé dans les réglages', function () {
    $this->memberA->update(['notification_prefs' => ['chat' => false]]);
    $this->memberA->deviceTokens()->create(['token' => 'ExponentPushToken[a]']);

    (new SendPushJob([$this->memberA->id], ['key' => 'chat_message', 'params' => []], [], 'chat'))->handle(app(ExpoPushClient::class));
    Http::assertNothingSent();

    (new SendPushJob([$this->memberA->id], ['key' => 'chat_urgent', 'params' => []], [], 'urgent'))->handle(app(ExpoPushClient::class));
    Http::assertSent(fn ($request) => $request[0]['to'] === 'ExponentPushToken[a]' && $request[0]['priority'] === 'high');
});

it('pagine par curseur, 30 messages par page, du plus récent au plus ancien', function () {
    foreach (range(1, 35) as $i) {
        $this->channelA->messages()->create(['user_id' => $this->leadA->id, 'body' => "Message $i"]);
    }
    Sanctum::actingAs($this->memberA);

    $first = $this->getJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages")->assertOk()->assertJsonCount(30, 'data');
    expect($first->json('data.0.body'))->toBe('Message 35');
    $this->getJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages?before={$first->json('next_cursor')}")
        ->assertJsonCount(5, 'data')->assertJsonPath('next_cursor', null);

    $unread = fn () => collect($this->getJson('/api/v1/chat/channels')->json('data'))->firstWhere('id', $this->channelA->ulid)['unread_count'];
    expect($unread())->toBe(35);
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/read")->assertNoContent();
    expect($unread())->toBe(0);
});

it('réserve l\'épinglage, le sondage et la modération au responsable de son groupe', function () {
    Sanctum::actingAs($this->memberA);
    $id = $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Consigne ?'])->json('data.id');
    $this->postJson("/api/v1/chat/messages/{$id}/pin")->assertForbidden();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['type' => 'poll', 'body' => 'Pause ?', 'options' => ['Oui', 'Non']])->assertForbidden();

    Sanctum::actingAs($this->leadB);
    $this->postJson("/api/v1/chat/messages/{$id}/pin")->assertForbidden();
    $this->deleteJson("/api/v1/chat/messages/{$id}")->assertForbidden();

    Sanctum::actingAs($this->leadA);
    $this->postJson("/api/v1/chat/messages/{$id}/pin")->assertOk()->assertJsonPath('data.is_pinned', true);
    $pollId = $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['type' => 'poll', 'body' => 'Pause à 10 h ?', 'options' => ['Oui', 'Non']])
        ->assertCreated()->json('data.id');
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['type' => 'poll', 'body' => 'Trop', 'options' => ['1', '2', '3', '4', '5']])->assertUnprocessable();

    Sanctum::actingAs($this->memberA);
    $this->postJson("/api/v1/chat/messages/{$pollId}/vote", ['option_index' => 5])->assertUnprocessable();
    $this->postJson("/api/v1/chat/messages/{$pollId}/vote", ['option_index' => 0])->assertOk();
    $this->postJson("/api/v1/chat/messages/{$pollId}/vote", ['option_index' => 1])->assertOk()
        ->assertJsonPath('data.poll.total', 1)->assertJsonPath('data.poll.my_vote', 1)->assertJsonPath('data.poll.options.1.votes', 1);
    expect(collect($this->getJson('/api/v1/chat/channels')->json('data'))->firstWhere('id', $this->channelA->ulid)['pinned_message']['id'])->toBe($id);
});

it('signale, supprime et met en sourdine', function () {
    Sanctum::actingAs($this->memberA);
    $id = $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Message déplacé'])->json('data.id');

    Sanctum::actingAs($this->leadA);
    $this->postJson("/api/v1/chat/messages/{$id}/report", ['reason' => 'Insulte'])->assertNoContent();
    expect(MessageReport::where('status', 'open')->count())->toBe(1);
    $this->deleteJson("/api/v1/chat/messages/{$id}")->assertNoContent();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/block", ['user_id' => $this->memberA->ulid, 'minutes' => 60])->assertNoContent();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/block", ['user_id' => 'x', 'minutes' => 60])->assertUnprocessable();

    Sanctum::actingAs($this->memberA);
    $this->getJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages")
        ->assertJsonPath('data.0.deleted', true)->assertJsonPath('data.0.body', null);
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Encore moi'])->assertForbidden();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/block", ['user_id' => $this->leadA->ulid, 'minutes' => 60])->assertForbidden();
    expect(MessageReport::where('status', 'open')->count())->toBe(0);
});

it('masque les mots interdits', function () {
    BannedWord::create(['word' => 'idiot']);
    Sanctum::actingAs($this->memberA);

    $this->postJson("/api/v1/chat/channels/{$this->general->ulid}/messages", ['body' => 'Quel IDIOT ce chrono'])
        ->assertCreated()->assertJsonPath('data.body', 'Quel ***** ce chrono');
    $this->postJson("/api/v1/chat/channels/{$this->general->ulid}/messages", [])->assertUnprocessable();
});

it('réserve l\'écriture des annonces aux admins et bloque un salon archivé', function () {
    $announcements = ChatChannel::create(['type' => 'announcement', 'name' => ['fr' => 'Annonces']]);
    Sanctum::actingAs($this->memberA);
    $this->getJson("/api/v1/chat/channels/{$announcements->ulid}/messages")->assertOk();
    $this->postJson("/api/v1/chat/channels/{$announcements->ulid}/messages", ['body' => 'Coucou'])->assertForbidden();

    $this->channelA->update(['is_archived' => true]);
    $this->getJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages")->assertOk();
    $this->postJson("/api/v1/chat/channels/{$this->channelA->ulid}/messages", ['body' => 'Trop tard'])->assertForbidden();

    Sanctum::actingAs(admin());
    $this->postJson("/api/v1/chat/channels/{$announcements->ulid}/messages", ['body' => 'Départ à 8 h'])->assertCreated();
});

it('limite l\'envoi à 20 messages par minute', function () {
    Sanctum::actingAs($this->memberA);
    foreach (range(1, 20) as $i) {
        $this->postJson("/api/v1/chat/channels/{$this->general->ulid}/messages", ['body' => "m$i"])->assertCreated();
    }

    $this->postJson("/api/v1/chat/channels/{$this->general->ulid}/messages", ['body' => 'm21'])->assertStatus(429);
});

it('accepte une photo et un message vocal de 60 secondes au plus, servis par URL signée', function () {
    Sanctum::actingAs($this->memberA);
    $url = "/api/v1/chat/channels/{$this->channelA->ulid}/messages";
    $headers = ['Accept' => 'application/json'];

    $photo = $this->post($url, ['type' => 'image', 'attachment' => UploadedFile::fake()->image('photo.jpg')], $headers)->assertCreated();
    $this->get($photo->json('data.attachment_url'))->assertOk();
    $this->get(strtok($photo->json('data.attachment_url'), '?'))->assertForbidden();

    $this->post($url, ['type' => 'image', 'attachment' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')], $headers)->assertUnprocessable();
    $this->post($url, ['type' => 'image', 'attachment' => UploadedFile::fake()->image('lourd.jpg')->size(6000)], $headers)->assertUnprocessable();
    $audio = UploadedFile::fake()->create('vocal.m4a', 200, 'audio/mp4');
    $this->post($url, ['type' => 'audio', 'attachment' => $audio, 'duration' => 75], $headers)->assertUnprocessable();
    $this->post($url, ['type' => 'audio', 'attachment' => $audio, 'duration' => 42], $headers)->assertCreated()->assertJsonPath('data.duration', 42);
});

it('applique la politique de conservation', function () {
    $old = $this->channelA->messages()->create(['user_id' => $this->leadA->id, 'body' => 'Vieux']);
    Message::whereKey($old->id)->update(['created_at' => now()->subMonths(7)]);
    $this->channelA->messages()->create(['user_id' => $this->leadA->id, 'body' => 'Récent']);
    $this->edition->update(['ends_on' => now()->subDays(40), 'starts_on' => now()->subDays(41)]);

    $this->artisan('data:purge')->assertSuccessful();

    expect($this->channelA->messages()->pluck('body')->all())->toBe(['Récent'])
        ->and($this->channelA->fresh()->is_archived)->toBeTrue();
});
