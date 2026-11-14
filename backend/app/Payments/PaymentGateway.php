<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * Contrat commun aux moyens de paiement en ligne (CMI, faux paiement de test).
 */
interface PaymentGateway
{
    public function name(): string;

    /**
     * Prépare le paiement et renvoie l'URL à ouvrir dans l'app (expo-web-browser).
     */
    public function createCheckout(Order $order, Payment $payment): string;

    /**
     * Lit et vérifie le callback serveur de la banque (signature comprise).
     */
    public function handleCallback(Request $request): CallbackResult;

    /**
     * Rembourse un paiement. Renvoie false si le remboursement doit être fait à la main.
     */
    public function refund(Payment $payment): bool;
}
