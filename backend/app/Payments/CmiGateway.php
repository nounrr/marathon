<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * CMI (cartes marocaines et internationales, 3D Secure), page de paiement hébergée.
 *
 * Le hash suit l'algorithme « ver3 » de CMI : valeurs des paramètres triés par
 * nom, séparées par « | », suivies de la clé du magasin, puis SHA-512 en base64.
 * À valider avec les identifiants de test CMI de la Fondation.
 */
class CmiGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'cmi';
    }

    public function createCheckout(Order $order, Payment $payment): string
    {
        return URL::temporarySignedRoute('payments.cmi.redirect', now()->addMinutes(30), ['payment' => $payment->ulid]);
    }

    /**
     * Champs du formulaire envoyé à CMI (hash compris).
     *
     * @return array<string, string>
     */
    public function formFields(Payment $payment): array
    {
        $order = $payment->order;
        $user = $order->user;

        $fields = [
            'clientid' => (string) config('deuxmers.payment.cmi.client_id'),
            'amount' => number_format($payment->amount_cents / 100, 2, '.', ''),
            'currency' => '504',
            'oid' => $payment->ulid,
            'okUrl' => route('payments.cmi.return'),
            'failUrl' => route('payments.cmi.return'),
            'callbackUrl' => route('payments.cmi.callback'),
            'shopurl' => config('app.url'),
            'TranType' => 'PreAuth',
            'storetype' => '3D_PAY_HOSTING',
            'hashAlgorithm' => 'ver3',
            'lang' => in_array($user->preferredLocale(), ['ar', 'ary'], true) ? 'ar' : ($user->preferredLocale() === 'en' ? 'en' : 'fr'),
            'rnd' => Str::random(20),
            'encoding' => 'UTF-8',
            'email' => $user->email,
            'BillToName' => $user->name,
            'AutoRedirect' => 'true',
        ];
        $fields['HASH'] = $this->hash($fields);

        return $fields;
    }

    public function gatewayUrl(): string
    {
        return (string) config('deuxmers.payment.cmi.gateway_url');
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function hash(array $params): string
    {
        $params = array_filter(
            $params,
            fn ($key) => ! in_array(strtolower((string) $key), ['hash', 'encoding'], true),
            ARRAY_FILTER_USE_KEY,
        );
        uksort($params, fn ($a, $b) => strcasecmp((string) $a, (string) $b));

        $escape = fn ($value) => str_replace('|', '\\|', str_replace('\\', '\\\\', trim((string) $value)));
        $plain = implode('|', array_map($escape, $params)).'|'.$escape(config('deuxmers.payment.cmi.store_key'));

        return base64_encode(pack('H*', hash('sha512', $plain)));
    }

    public function handleCallback(Request $request): CallbackResult
    {
        $params = $request->post();
        $received = (string) ($params['HASH'] ?? '');
        $verified = $received !== '' && hash_equals($this->hash($params), $received);

        return new CallbackResult(
            verified: $verified,
            success: ($params['ProcReturnCode'] ?? null) === '00',
            paymentUlid: $params['oid'] ?? null,
            amountCents: isset($params['amount']) ? (int) round(((float) $params['amount']) * 100) : null,
            gatewayRef: $params['TransId'] ?? null,
            payload: collect($params)->only(['oid', 'amount', 'ProcReturnCode', 'Response', 'TransId', 'AuthCode', 'mdStatus', 'EXTRA_TRXDATE'])->all(),
        );
    }

    /**
     * Le remboursement CMI se fait dans le back-office CMI : l'admin le fait
     * là-bas puis le marque comme remboursé dans le panneau.
     */
    public function refund(Payment $payment): bool
    {
        return false;
    }
}
