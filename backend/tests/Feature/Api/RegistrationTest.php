<?php

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Jobs\SendPushJob;
use App\Mail\AppMail;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Race;
use App\Models\Registration;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\QrTokenService;
use App\Services\RegistrationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->semi = Race::factory()->create(['bib_from' => 1, 'bib_to' => 4999]);
    $this->kids = Race::factory()->kids()->for($this->semi->edition)->create();
    [$this->user, $this->adult] = runner();
});

function certificateFile(): UploadedFile
{
    return UploadedFile::fake()->create('certificat.pdf', 300, 'application/pdf');
}

it('donne deux dossards avec QR code au parent et à son enfant une fois les certificats validés', function () {
    $child = Participant::factory()->child(9)->for($this->user)->create();
    $order = app(OrderService::class)->create($this->user, ['items' => [
        ['race_id' => $this->semi->ulid, 'participant_id' => $this->adult->ulid, 'target_time' => '1:25:00'],
        ['race_id' => $this->kids->ulid, 'participant_id' => $child->ulid, 'parental_consent' => true, 'parental_consent_name' => 'Salma'],
    ]]);
    app(PaymentService::class)->payCash($order, 'R1', admin());
    Sanctum::actingAs($this->user);

    foreach ($order->registrations as $registration) {
        $this->post("/api/v1/registrations/{$registration->ulid}/certificate", ['file' => certificateFile(), 'health_data_consent' => true], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.certificate.status', 'uploaded');
        app(RegistrationService::class)->approveCertificate($registration->fresh()->certificate, admin());
    }

    $response = $this->getJson('/api/v1/me/registrations')->assertOk()->assertJsonCount(2, 'data');
    $bibs = collect($response->json('data'))->keyBy('race.id');

    expect($bibs[$this->semi->ulid]['bib_number'])->toBe(1)
        ->and($bibs[$this->semi->ulid]['start_wave'])->toBe('A')
        ->and($bibs[$this->semi->ulid]['status'])->toBe('confirmed')
        ->and($bibs[$this->kids->ulid]['bib_number'])->toBe(9000)
        ->and($bibs[$this->kids->ulid]['qr_token'])->toBeString()
        ->and($bibs[$this->kids->ulid]['qr_token'])->not->toContain($order->registrations[1]->ulid);
});

it('notifie le coureur avec le motif quand son certificat est refusé, et accepte un nouvel envoi', function () {
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    Sanctum::actingAs($this->user);
    $upload = fn () => $this->post("/api/v1/registrations/{$registration->ulid}/certificate", ['file' => certificateFile(), 'health_data_consent' => true], ['Accept' => 'application/json']);
    $upload()->assertCreated();

    Queue::fake();
    app(RegistrationService::class)->rejectCertificate($registration->certificate, admin(), 'Document illisible');

    Queue::assertPushed(SendPushJob::class, fn (SendPushJob $job) => $job->content['key'] === 'certificate_rejected'
        && $job->content['params']['reason'] === 'Document illisible' && $job->userIds === [$this->user->id]);
    Mail::assertQueued(AppMail::class, fn (AppMail $mail) => $mail->type === 'certificate_rejected');
    $this->getJson("/api/v1/registrations/{$registration->ulid}")
        ->assertJsonPath('data.certificate.status', 'rejected')
        ->assertJsonPath('data.certificate.reject_reason', 'Document illisible');

    $upload()->assertCreated()->assertJsonPath('data.certificate.status', 'uploaded')->assertJsonPath('data.certificate.reject_reason', null);
    expect($registration->fresh()->certificate->status)->toBe(CertificateStatus::Uploaded);
});

it('refuse un certificat trop lourd, d\'un mauvais type ou d\'un autre compte', function () {
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    $url = "/api/v1/registrations/{$registration->ulid}/certificate";
    $headers = ['Accept' => 'application/json'];

    Sanctum::actingAs($this->user);
    $this->post($url, ['file' => UploadedFile::fake()->create('c.pdf', 6000, 'application/pdf'), 'health_data_consent' => true], $headers)->assertUnprocessable();
    $this->post($url, ['file' => UploadedFile::fake()->create('c.exe', 10), 'health_data_consent' => true], $headers)->assertUnprocessable();
    $this->post($url, ['file' => certificateFile()], $headers)->assertUnprocessable()->assertJsonValidationErrors('health_data_consent');

    Sanctum::actingAs(runner()[0]);
    $this->post($url, ['file' => certificateFile(), 'health_data_consent' => true], $headers)->assertForbidden();
    $this->getJson("/api/v1/registrations/{$registration->ulid}")->assertForbidden();
});

it('sert le certificat seulement par une URL signée', function () {
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    app(RegistrationService::class)->storeCertificate($registration, certificateFile());
    Sanctum::actingAs($this->user);

    $url = $this->getJson("/api/v1/registrations/{$registration->ulid}")->json('data.certificate.url');
    $this->get($url)->assertOk();
    $this->get(strtok($url, '?'))->assertForbidden();
});

it('marque le kit comme remis au scan du dossard, une seule fois', function () {
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    app(RegistrationService::class)->storeCertificate($registration, certificateFile());
    $token = app(QrTokenService::class)->make('bib', $registration->ulid);

    Sanctum::actingAs($this->user);
    $this->postJson('/api/v1/staff/bibs/scan', ['token' => $token])->assertForbidden();

    Sanctum::actingAs(admin());
    $this->postJson('/api/v1/staff/bibs/scan', ['token' => $token])->assertStatus(409);
    app(RegistrationService::class)->approveCertificate($registration->fresh()->certificate, admin());
    $this->postJson('/api/v1/staff/bibs/scan', ['token' => 'nimporte'])->assertUnprocessable();
    $this->postJson('/api/v1/staff/bibs/scan', ['token' => $token])->assertOk()->assertJsonPath('data.kit_collected', true);
    $this->postJson('/api/v1/staff/bibs/scan', ['token' => $token])->assertStatus(409);
});

it('transfère un dossard : le destinataire complète ses informations et paie les frais', function () {
    $this->semi->update(['transfer_fee_cents' => 5000, 'transfer_deadline_at' => now()->addMonth()]);
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    app(RegistrationService::class)->storeCertificate($registration, certificateFile());
    app(RegistrationService::class)->approveCertificate($registration->fresh()->certificate, admin());
    [$friend, $friendParticipant] = runner(['email' => 'ami@example.com']);

    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/registrations/{$registration->ulid}/transfer", ['to_email' => $this->user->email])->assertUnprocessable();
    $transferId = $this->postJson("/api/v1/registrations/{$registration->ulid}/transfer", ['to_email' => 'Ami@example.com'])
        ->assertCreated()->json('data.id');

    Sanctum::actingAs(runner()[0]);
    $this->postJson("/api/v1/transfers/{$transferId}/accept", ['participant_id' => 'x'])->assertForbidden();

    Sanctum::actingAs($friend);
    $this->getJson('/api/v1/me/transfers')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.fee_cents', 5000);
    $orderId = $this->postJson("/api/v1/transfers/{$transferId}/accept", ['participant_id' => $friendParticipant->ulid])
        ->assertCreated()->assertJsonPath('data.total_cents', 5000)->json('data.id');
    expect($this->semi->remainingPlaces())->toBe(99);

    app(PaymentService::class)->payCash(Order::firstWhere('ulid', $orderId), 'R2', admin());

    $new = Registration::where('participant_id', $friendParticipant->id)->first();
    expect($registration->fresh()->status)->toBe(RegistrationStatus::Transferred)
        ->and($registration->fresh()->bib_number)->toBeNull()
        ->and($new->status)->toBe(RegistrationStatus::Paid)
        ->and($new->bib_number)->toBe(1)
        ->and($new->certificate)->toBeNull()
        ->and($this->semi->remainingPlaces())->toBe(99);
});

it('refuse un transfert après la date limite', function () {
    $this->semi->update(['transfer_deadline_at' => now()->subDay()]);
    $registration = paidOrder($this->user, $this->semi, $this->adult)->registrations->first();
    Sanctum::actingAs($this->user);

    $this->postJson("/api/v1/registrations/{$registration->ulid}/transfer", ['to_email' => 'ami@example.com'])->assertStatus(409);
});

it('envoie les rappels de certificat à J-30, J-14 et J-7 seulement', function () {
    paidOrder($this->user, $this->semi, $this->adult);
    Queue::fake();

    $this->travelTo($this->semi->starts_at->copy()->subDays(20));
    $this->artisan('certificates:remind');
    Queue::assertNothingPushed();

    $this->travelTo($this->semi->starts_at->copy()->subDays(14)->setTime(9, 0));
    $this->artisan('certificates:remind');
    Queue::assertPushed(SendPushJob::class, fn (SendPushJob $job) => $job->content['key'] === 'certificate_reminder' && $job->category === 'reminders');
});
