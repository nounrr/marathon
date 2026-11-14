<?php

use App\Enums\Role;
use App\Events\TaskUpdated;
use App\Jobs\SendPushJob;
use App\Models\Edition;
use App\Models\HelpAlert;
use App\Models\User;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\QrTokenService;
use App\Services\VolunteerService;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->edition = Edition::factory()->create();
    $day = $this->edition->ends_on->copy();
    $this->shift = VolunteerShift::create(['edition_id' => $this->edition->id, 'name' => ['fr' => 'Course principale'], 'starts_at' => $day->copy()->setTime(6, 0), 'ends_at' => $day->copy()->setTime(13, 0)]);
    $this->otherShift = VolunteerShift::create(['edition_id' => $this->edition->id, 'name' => ['fr' => 'Rangement'], 'starts_at' => $day->copy()->setTime(13, 0), 'ends_at' => $day->copy()->setTime(17, 0)]);
    $this->volunteers = app(VolunteerService::class);
});

/**
 * Bénévole approuvé pour l'édition en cours.
 */
function volunteer(Edition $edition, array $profile = [], array $user = []): VolunteerProfile
{
    $account = User::factory()->create($user);
    $account->assignRole(Role::Volunteer->value);

    return VolunteerProfile::create(array_merge([
        'user_id' => $account->id, 'edition_id' => $edition->id, 'status' => 'approved',
        'languages' => ['fr'], 'skills' => [], 'birth_date' => '1995-01-01',
    ], $profile));
}

function makeGroup(Edition $edition, VolunteerShift $shift, array $attributes = []): VolunteerGroup
{
    return VolunteerGroup::create(array_merge([
        'edition_id' => $edition->id, 'shift_id' => $shift->id, 'name' => 'Ravitaillement km 10', 'required_count' => 2,
    ], $attributes));
}

it('enregistre une candidature bénévole avec ses créneaux', function () {
    Sanctum::actingAs(User::factory()->create());
    $payload = [
        'birth_date' => '1998-04-01', 'languages' => ['fr', 'ar'], 'skills' => ['first_aid'], 'tshirt_size' => 'M',
        'emergency_contact' => ['name' => 'Papa', 'phone' => '+212600000001'], 'shift_ids' => [$this->shift->ulid],
    ];

    $this->getJson('/api/v1/volunteer/shifts')->assertOk()->assertJsonCount(2, 'data');
    $this->postJson('/api/v1/volunteer/profile', $payload)->assertCreated()
        ->assertJsonPath('data.status', 'applied')->assertJsonCount(1, 'data.shifts');
    $this->postJson('/api/v1/volunteer/profile', $payload)->assertStatus(409);
    $this->getJson('/api/v1/volunteer/group')->assertForbidden();
});

it('refuse un candidat de moins de 18 ans et une candidature incomplète', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/volunteer/profile', [
        'birth_date' => now()->subYears(16)->toDateString(), 'languages' => ['fr'], 'tshirt_size' => 'M',
        'emergency_contact' => ['name' => 'Papa', 'phone' => '0600'], 'shift_ids' => [$this->shift->ulid],
    ])->assertUnprocessable()->assertJsonValidationErrors('birth_date');
    $this->postJson('/api/v1/volunteer/profile', [])->assertUnprocessable()->assertJsonValidationErrors(['languages', 'shift_ids']);
    $this->postJson('/api/v1/volunteer/profile', [])->assertUnprocessable();
});

it('montre à chaque bénévole son groupe, son responsable et ses tâches, et seulement les siens', function () {
    $groupA = makeGroup($this->edition, $this->shift, ['name' => 'Groupe A']);
    $groupB = makeGroup($this->edition, $this->shift, ['name' => 'Groupe B']);
    $lead = volunteer($this->edition, [], ['phone' => '+212611111111']);
    $this->volunteers->addMember($groupA, $lead, 'lead');
    $members = collect(range(1, 10))->map(fn () => tap(volunteer($this->edition), fn ($profile) => $this->volunteers->addMember($groupA, $profile)));
    $outsider = volunteer($this->edition);
    $this->volunteers->addMember($groupB, $outsider);

    $taskA = $groupA->tasks()->create(['title' => 'Installer les tables']);
    $groupB->tasks()->create(['title' => 'Tâche du groupe B']);

    Sanctum::actingAs($members[0]->user);
    $this->getJson('/api/v1/volunteer/group')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Groupe A')
        ->assertJsonPath('data.0.my_role', 'member')
        ->assertJsonPath('data.0.leads.0.phone', '+212611111111')
        ->assertJsonCount(11, 'data.0.members')
        ->assertJsonPath('data.0.coverage', null);
    $this->getJson('/api/v1/volunteer/tasks')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Installer les tables');

    Sanctum::actingAs($outsider->user);
    $this->getJson('/api/v1/volunteer/group')->assertJsonPath('data.0.name', 'Groupe B');
    $this->patchJson("/api/v1/volunteer/tasks/{$taskA->ulid}", ['status' => 'done'])->assertForbidden();
    $this->getJson("/api/v1/lead/groups/{$groupA->ulid}/tasks")->assertForbidden();
    $this->getJson("/api/v1/lead/groups/{$groupA->ulid}/attendance")->assertForbidden();
});

it('empêche un bénévole d\'être dans deux groupes sur le même créneau', function () {
    $profile = volunteer($this->edition);
    $this->volunteers->addMember(makeGroup($this->edition, $this->shift), $profile);

    expect(fn () => $this->volunteers->addMember(makeGroup($this->edition, $this->shift, ['name' => 'Autre']), $profile))
        ->toThrow(DomainException::class);

    $this->volunteers->addMember(makeGroup($this->edition, $this->otherShift, ['name' => 'Rangement']), $profile);
    expect($profile->groups()->count())->toBe(2);
});

it('classe les candidats selon les besoins du groupe', function () {
    $group = makeGroup($this->edition, $this->shift, ['needed_languages' => ['en'], 'needed_skills' => ['first_aid']]);
    $best = volunteer($this->edition, ['languages' => ['fr', 'en'], 'skills' => ['first_aid']]);
    $best->shifts()->attach($this->shift->id);
    $average = volunteer($this->edition, ['languages' => ['en']]);
    volunteer($this->edition, ['status' => 'applied']);
    $busy = volunteer($this->edition);
    $this->volunteers->addMember(makeGroup($this->edition, $this->shift, ['name' => 'Pris']), $busy);

    $suggestions = $this->volunteers->suggest($group);

    expect($suggestions->pluck('profile.id')->all())->toBe([$best->id, $average->id])
        ->and($suggestions[0]['score'])->toBe(6);
});

it('prévient les membres quand le responsable crée une tâche, et diffuse l\'avancement en temps réel', function () {
    $group = makeGroup($this->edition, $this->shift);
    $lead = volunteer($this->edition);
    $member = volunteer($this->edition);
    $this->volunteers->addMember($group, $lead, 'lead');
    $this->volunteers->addMember($group, $member);

    Queue::fake();
    Event::fake([TaskUpdated::class]);
    Sanctum::actingAs($lead->user);

    $this->postJson("/api/v1/lead/groups/{$group->ulid}/tasks", [])->assertUnprocessable()->assertJsonValidationErrors('title');
    $taskId = $this->postJson("/api/v1/lead/groups/{$group->ulid}/tasks", [
        'title' => 'Distribuer l\'eau', 'priority' => 'high', 'assignee_ids' => [$member->ulid],
    ])->assertCreated()->assertJsonPath('data.assignees.0.done', false)->json('data.id');

    Queue::assertPushed(SendPushJob::class, fn (SendPushJob $job) => $job->content['key'] === 'task_created' && $job->userIds === [$member->user_id]);
    Event::assertDispatched(TaskUpdated::class, fn ($event) => $event->groupUlid === $group->ulid && $event->payload['action'] === 'created');

    Sanctum::actingAs($member->user);
    $this->patchJson("/api/v1/volunteer/tasks/{$taskId}", ['status' => 'done'])->assertOk()->assertJsonPath('data.status', 'done');
    Event::assertDispatched(TaskUpdated::class, fn ($event) => $event->payload['action'] === 'status' && $event->payload['task']['status'] === 'done');

    Sanctum::actingAs($lead->user);
    $this->patchJson("/api/v1/lead/groups/{$group->ulid}/tasks/{$taskId}", ['title' => 'Distribuer l\'eau et les fruits'])->assertOk();
    $this->deleteJson("/api/v1/lead/groups/{$group->ulid}/tasks/{$taskId}")->assertNoContent();
});

it('enregistre les pointages scannés hors ligne, une seule fois chacun', function () {
    $group = makeGroup($this->edition, $this->shift);
    $lead = volunteer($this->edition);
    $member = volunteer($this->edition);
    $stranger = volunteer($this->edition);
    $this->volunteers->addMember($group, $lead, 'lead');
    $this->volunteers->addMember($group, $member);
    $tokens = app(QrTokenService::class);

    Sanctum::actingAs($member->user);
    $token = $this->getJson('/api/v1/volunteer/qr')->assertOk()->json('data.token');
    expect($token)->not->toContain($member->ulid);
    $this->postJson("/api/v1/lead/groups/{$group->ulid}/checkins", ['scans' => [['token' => $token, 'type' => 'in']]])->assertForbidden();

    Sanctum::actingAs($lead->user);
    $offline = now()->subMinutes(40)->toIso8601String();
    $batch = ['scans' => [
        ['token' => $token, 'type' => 'in', 'scanned_at' => $offline, 'client_uuid' => 'scan-1'],
        ['token' => $tokens->make('volunteer', $stranger->ulid), 'type' => 'in', 'client_uuid' => 'scan-2'],
        ['token' => 'faux', 'type' => 'in', 'client_uuid' => 'scan-3'],
    ]];

    $this->postJson("/api/v1/lead/groups/{$group->ulid}/checkins", $batch)->assertOk()
        ->assertJsonPath('data.0.status', 'ok')->assertJsonPath('data.1.status', 'not_member')->assertJsonPath('data.2.status', 'invalid');
    $this->postJson("/api/v1/lead/groups/{$group->ulid}/checkins", $batch)->assertOk()->assertJsonPath('data.0.status', 'duplicate');
    $this->postJson("/api/v1/lead/groups/{$group->ulid}/checkins", ['scans' => [['token' => $token, 'type' => 'peut-être']]])->assertUnprocessable();

    expect($member->checkins()->count())->toBe(1)
        ->and($member->checkins()->first()->scanned_at->toIso8601String())->toBe($offline);
    $this->getJson("/api/v1/lead/groups/{$group->ulid}/attendance")->assertOk()
        ->assertJsonPath('data.coverage.present', 1)->assertJsonPath('data.coverage.level', 'red')
        ->assertJsonPath('data.members.1.status', 'present')->assertJsonPath('data.members.0.status', 'absent');
});

it('alerte le responsable et les admins avec le bouton Besoin d\'aide', function () {
    $group = makeGroup($this->edition, $this->shift);
    $lead = volunteer($this->edition);
    $member = volunteer($this->edition);
    $this->volunteers->addMember($group, $lead, 'lead');
    $this->volunteers->addMember($group, $member);
    $admin = admin();

    Queue::fake();
    Sanctum::actingAs($member->user);
    $this->postJson('/api/v1/volunteer/help', ['lat' => 35.78])->assertUnprocessable();
    $this->postJson('/api/v1/volunteer/help', ['message' => 'Un coureur est tombé', 'lat' => 35.78, 'lng' => -5.81])->assertCreated();

    Queue::assertPushed(SendPushJob::class, fn (SendPushJob $job) => $job->category === 'urgent'
        && $job->content['key'] === 'help_requested' && empty(array_diff([$lead->user_id, $admin->id], $job->userIds)));
    expect(HelpAlert::first()->lat)->toBe(35.78);
});

it('calcule les heures et les points puis génère l\'attestation PDF', function () {
    $group = makeGroup($this->edition, $this->shift);
    $lead = volunteer($this->edition);
    $member = volunteer($this->edition);
    $this->volunteers->addMember($group, $lead, 'lead');
    $this->volunteers->addMember($group, $member);
    $token = app(QrTokenService::class)->make('volunteer', $member->ulid);
    $start = now()->subHours(5);
    $this->volunteers->recordCheckins($group, $lead->user, [
        ['token' => $token, 'type' => 'in', 'scanned_at' => $start->toIso8601String()],
        ['token' => $token, 'type' => 'out', 'scanned_at' => $start->copy()->addHours(4)->addMinutes(30)->toIso8601String()],
    ]);

    Sanctum::actingAs($member->user);
    $this->getJson('/api/v1/volunteer/certificate')->assertNotFound();
    $this->getJson('/api/v1/volunteer/points')->assertOk()->assertJsonPath('data.points', 10)->assertJsonPath('data.completed_shifts', 1);

    $this->artisan('volunteers:issue-certificates')->assertSuccessful();

    $url = $this->getJson('/api/v1/volunteer/certificate')->assertOk()->assertJsonPath('data.hours', 4.5)->json('data.url');
    $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($member->fresh()->points)->toBe(10);
});
