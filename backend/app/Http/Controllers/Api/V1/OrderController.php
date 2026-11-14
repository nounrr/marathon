<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Payments\PaymentGateway;
use App\Services\OrderService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class OrderController extends Controller
{
    /**
     * Créer le panier (courses, participants, options, code promo). Les places sont réservées 20 minutes.
     */
    public function store(StoreOrderRequest $request, OrderService $orders): JsonResponse
    {
        $order = $orders->create($request->user(), $request->validated());

        return (new OrderResource($order->load('registrations.order', 'registrations.certificate', 'promoCode')))
            ->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('registrations.race', 'registrations.participant', 'registrations.order', 'registrations.certificate', 'promoCode'));
    }

    /**
     * Renvoie l'URL de la page de paiement à ouvrir dans l'app.
     */
    public function checkout(Order $order, PaymentService $payments, PaymentGateway $gateway): JsonResponse
    {
        Gate::authorize('pay', $order);

        try {
            $url = $payments->startCheckout($order, $gateway);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json(['data' => [
            'url' => $url,
            'paid' => $url === null,
            'return_url' => config('deuxmers.app_scheme').'://payment/return?order='.$order->ulid,
        ]]);
    }

    /**
     * Lien temporaire vers le reçu PDF.
     */
    public function receipt(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);
        abort_if($order->receipt_path === null, 404);

        return response()->json(['data' => [
            'url' => URL::temporarySignedRoute('files.receipt', now()->addMinutes(config('deuxmers.signed_url_minutes')), ['order' => $order->ulid]),
        ]]);
    }
}
