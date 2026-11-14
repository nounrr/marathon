<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Faux paiement pour le développement et les tests (PAYMENT_GATEWAY=fake).
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Order $order, Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.fake.page', now()->addMinutes(30), ['payment' => $payment->ulid]);
    }

    public function handleCallback(Request $request): CallbackResult
    {
        $payment = Payment::where('ulid', $request->route('payment'))->first();

        return new CallbackResult(
            verified: $request->hasValidSignature() && $payment !== null,
            success: $request->query('result') === 'paid',
            paymentUlid: $payment?->ulid,
            amountCents: $payment?->amount_cents,
            gatewayRef: 'FAKE-'.strtoupper(substr((string) $payment?->ulid, -8)),
            payload: ['result' => $request->query('result')],
        );
    }

    public function refund(Payment $payment): bool
    {
        return true;
    }
}
