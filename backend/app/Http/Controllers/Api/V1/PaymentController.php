<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Payments\CmiGateway;
use App\Payments\FakeGateway;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Callback serveur de CMI. C'est le seul endroit où un paiement en ligne passe à « payé ».
     *
     * @unauthenticated
     */
    public function cmiCallback(Request $request, CmiGateway $gateway): Response
    {
        $result = $gateway->handleCallback($request);

        if (! $result->verified) {
            return response('FAILURE', 200)->header('Content-Type', 'text/plain');
        }

        $paid = $this->payments->handleCallback($result);

        return response($paid ? 'ACTION=POSTAUTH' : 'APPROVED', 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Retour du navigateur après le paiement : on renvoie vers l'app, qui relit l'état du panier.
     *
     * @unauthenticated
     */
    public function cmiReturn(Request $request): RedirectResponse
    {
        $payment = Payment::where('ulid', (string) $request->input('oid'))->first();

        return redirect()->away($this->deepLink($payment));
    }

    /**
     * Page intermédiaire qui envoie le formulaire signé vers CMI.
     */
    public function cmiRedirect(Request $request, string $payment, CmiGateway $gateway): View
    {
        abort_unless($request->hasValidSignature(), 403);
        $payment = Payment::where('ulid', $payment)->where('gateway', 'cmi')->firstOrFail();

        return view('payments.cmi-redirect', ['action' => $gateway->gatewayUrl(), 'fields' => $gateway->formFields($payment)]);
    }

    public function fakePage(Request $request, string $payment): View
    {
        abort_unless(config('deuxmers.payment.gateway') === 'fake' && $request->hasValidSignature(), 404);
        $payment = Payment::where('ulid', $payment)->firstOrFail();

        $link = fn (string $result) => URL::temporarySignedRoute('payments.fake.complete', now()->addMinutes(30), ['payment' => $payment->ulid, 'result' => $result]);

        return view('payments.fake', ['payment' => $payment, 'payUrl' => $link('paid'), 'failUrl' => $link('failed')]);
    }

    public function fakeComplete(Request $request, string $payment, FakeGateway $gateway): RedirectResponse
    {
        abort_unless(config('deuxmers.payment.gateway') === 'fake', 404);

        $this->payments->handleCallback($gateway->handleCallback($request));

        return redirect()->away($this->deepLink(Payment::where('ulid', $payment)->first()));
    }

    private function deepLink(?Payment $payment): string
    {
        return config('deuxmers.app_scheme').'://payment/return'.($payment ? '?order='.$payment->order->ulid : '');
    }
}
