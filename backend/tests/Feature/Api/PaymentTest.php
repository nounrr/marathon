<?php

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\AppMail;
use App\Models\Payment;
use App\Models\Race;
use App\Payments\CmiGateway;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->race = Race::factory()->create();
    [$this->user, $this->participant] = runner();
    $this->order = app(OrderService::class)->create($this->user, ['items' => [['race_id' => $this->race->ulid, 'participant_id' => $this->participant->ulid]]]);
});

it('paie avec le faux paiement : seul le callback signé marque le panier payé', function () {
    Sanctum::actingAs($this->user);
    $url = $this->postJson("/api/v1/orders/{$this->order->ulid}/checkout")->assertOk()->json('data.url');

    expect($url)->toContain('/payments/fake/')->and($this->order->fresh()->status)->toBe(OrderStatus::PendingPayment);

    $payment = Payment::first();
    $this->get($url)->assertOk()->assertSee('250,00');
    $this->get("/api/v1/payments/fake/{$payment->ulid}/complete?result=paid")->assertRedirect();
    expect($this->order->fresh()->status)->toBe(OrderStatus::PendingPayment);

    $complete = URL::temporarySignedRoute('payments.fake.complete', now()->addMinutes(5), ['payment' => $payment->ulid, 'result' => 'paid']);
    $this->get($complete)->assertRedirect("deuxmers://payment/return?order={$this->order->ulid}");

    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($this->order->registrations()->first()->status)->toBe(RegistrationStatus::Paid);
    Mail::assertQueued(AppMail::class, fn (AppMail $mail) => $mail->type === 'registration_paid' && $mail->file !== null);

    $this->getJson("/api/v1/orders/{$this->order->ulid}")->assertJsonPath('data.has_receipt', true);
    $receipt = $this->getJson("/api/v1/orders/{$this->order->ulid}/receipt")->assertOk()->json('data.url');
    $this->get($receipt)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(strtok($receipt, '?'))->assertForbidden();
});

it('refuse de payer un panier expiré', function () {
    Sanctum::actingAs($this->user);
    $this->travel(21)->minutes();

    $this->postJson("/api/v1/orders/{$this->order->ulid}/checkout")->assertStatus(409);
});

it('vérifie la signature du callback CMI et ne traite jamais deux fois un paiement', function () {
    config(['deuxmers.payment.gateway' => 'cmi', 'deuxmers.payment.cmi.store_key' => 'cle-secrete', 'deuxmers.payment.cmi.client_id' => '600001']);
    Sanctum::actingAs($this->user);
    $url = $this->postJson("/api/v1/orders/{$this->order->ulid}/checkout")->assertOk()->json('data.url');
    $payment = Payment::first();
    $this->get($url)->assertOk()->assertSee('3D_PAY_HOSTING')->assertSee('250.00');

    $params = ['oid' => $payment->ulid, 'amount' => '250.00', 'ProcReturnCode' => '00', 'Response' => 'Approved', 'TransId' => 'TX123', 'clientid' => '600001'];

    $this->post('/api/v1/payments/cmi/callback', $params + ['HASH' => 'faux'])->assertSee('FAILURE');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    $signed = $params + ['HASH' => app(CmiGateway::class)->hash($params)];
    $this->post('/api/v1/payments/cmi/callback', $signed)->assertSee('ACTION=POSTAUTH');
    $this->post('/api/v1/payments/cmi/callback', $signed)->assertSee('ACTION=POSTAUTH');

    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($payment->fresh()->gateway_ref)->toBe('TX123');
    Mail::assertQueuedCount(1);

    $this->post('/api/v1/payments/cmi/return', ['oid' => $payment->ulid])
        ->assertRedirect("deuxmers://payment/return?order={$this->order->ulid}");
});

it('refuse un callback CMI dont le montant ne correspond pas', function () {
    config(['deuxmers.payment.gateway' => 'cmi', 'deuxmers.payment.cmi.store_key' => 'cle-secrete']);
    Sanctum::actingAs($this->user);
    $this->postJson("/api/v1/orders/{$this->order->ulid}/checkout")->assertOk();
    $payment = Payment::first();
    $params = ['oid' => $payment->ulid, 'amount' => '1.00', 'ProcReturnCode' => '00'];

    $this->post('/api/v1/payments/cmi/callback', $params + ['HASH' => app(CmiGateway::class)->hash($params)])->assertSee('APPROVED');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and($this->order->fresh()->status)->toBe(OrderStatus::PendingPayment);
});

it('enregistre un paiement en espèces puis un remboursement, tous deux journalisés', function () {
    $admin = admin();
    $payments = app(PaymentService::class);

    $payment = $payments->payCash($this->order, 'RECU-0042', $admin);
    expect($this->order->fresh()->status)->toBe(OrderStatus::Paid)->and($payment->gateway_ref)->toBe('RECU-0042');

    $payments->refund($payment, $admin, manual: true, note: 'Blessure');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($this->order->registrations()->first()->status)->toBe(RegistrationStatus::Refunded)
        ->and(Activity::where('log_name', 'payments')->pluck('event')->all())->toBe(['cash', 'refund'])
        ->and($this->race->remainingPlaces())->toBe(100);
});
