<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Mail\AppMail;
use App\Models\Order;
use App\Models\Registration;
use App\Models\Transfer;
use App\Models\User;
use App\Payments\PaymentGateway;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransferController extends Controller
{
    /**
     * Transferts de dossard qui m'attendent (envoyés à mon email).
     */
    public function incoming(Request $request): JsonResponse
    {
        $transfers = Transfer::where('to_email', strtolower($request->user()->email))->where('status', 'pending')
            ->with('registration.race', 'fromUser')->latest('id')->get();

        return response()->json(['data' => $transfers->map(fn (Transfer $transfer) => $this->present($transfer))]);
    }

    /**
     * Le titulaire propose son dossard à une autre personne, par email.
     */
    public function store(Request $request, Registration $registration, Notifier $notifier): JsonResponse
    {
        Gate::authorize('update', $registration);
        $data = $request->validate(['to_email' => ['required', 'email', 'max:190']]);
        $email = strtolower($data['to_email']);

        if (! $registration->canBeTransferred()) {
            return response()->json(['message' => __('order.transfer_closed')], 409);
        }
        if ($email === strtolower($request->user()->email)) {
            throw ValidationException::withMessages(['to_email' => [__('order.transfer_self')]]);
        }

        Transfer::where('registration_id', $registration->id)->where('status', 'pending')->update(['status' => 'cancelled']);

        $transfer = Transfer::create([
            'registration_id' => $registration->id,
            'from_participant_id' => $registration->participant_id,
            'from_user_id' => $request->user()->id,
            'to_email' => $email,
            'status' => 'pending',
            'fee_cents' => $registration->race->transfer_fee_cents,
        ]);

        $recipient = User::where('email', $email)->first();
        $params = ['name' => $request->user()->name, 'race' => $registration->race->getTranslation('name', $recipient?->preferredLocale() ?? 'fr')];
        Mail::to($email)->locale($recipient?->preferredLocale() ?? 'fr')->queue(new AppMail('transfer_invite', $params));
        if ($recipient) {
            $notifier->push($recipient, 'transfer_invite', $params, ['transfer_id' => $transfer->ulid]);
        }

        return response()->json(['data' => $this->present($transfer->load('registration.race', 'fromUser'))], 201);
    }

    /**
     * Le destinataire accepte le dossard pour l'un de ses participants, puis paie les frais s'il y en a.
     */
    public function accept(Request $request, Transfer $transfer, OrderService $orders, PaymentService $payments): JsonResponse
    {
        abort_unless(strtolower($request->user()->email) === $transfer->to_email, 403);
        abort_unless($transfer->status === 'pending', 409, __('order.transfer_closed'));

        $data = $request->validate([
            'participant_id' => ['required', 'string'],
            'tshirt_size' => ['nullable', Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL', '6A', '8A', '10A', '12A'])],
            'target_time' => ['nullable', 'regex:/^\d{1,2}:[0-5]\d(:[0-5]\d)?$/'],
            'parental_consent' => ['nullable', 'boolean'],
            'parental_consent_name' => ['nullable', 'string', 'max:160'],
        ]);

        $source = $transfer->registration->load('race');
        $race = $source->race;
        $participant = $request->user()->participants()->where('ulid', $data['participant_id'])->first();
        abort_if($participant === null, 403);
        abort_unless($source->canBeTransferred(), 409, __('order.transfer_closed'));

        $error = $orders->checkEligibility($race, $participant, $data)
            ?? ($orders->alreadyRegistered($race, $participant) ? ['participant_id', __('order.already_registered')] : null);
        if ($error !== null) {
            throw ValidationException::withMessages([$error[0] => [$error[1]]]);
        }

        $order = DB::transaction(function () use ($request, $transfer, $race, $participant, $data, $source) {
            $order = Order::create([
                'user_id' => $request->user()->id,
                'kind' => 'transfer',
                'total_cents' => $transfer->fee_cents,
                'status' => OrderStatus::PendingPayment,
                'expires_at' => now()->addMinutes(config('deuxmers.reservation_minutes')),
                'terms_accepted_at' => now(),
            ]);
            $minor = $participant->ageOn($race->starts_at) < 18;
            $order->registrations()->create([
                'user_id' => $request->user()->id,
                'race_id' => $race->id,
                'participant_id' => $participant->id,
                'transfer_id' => $transfer->id,
                'status' => RegistrationStatus::PendingPayment,
                'price_cents' => $transfer->fee_cents,
                'target_time' => $data['target_time'] ?? null,
                'tshirt_size' => $data['tshirt_size'] ?? $source->tshirt_size,
                'options' => $source->options,
                'parental_consent_at' => $minor ? now() : null,
                'parental_consent_name' => $minor ? $data['parental_consent_name'] : null,
            ]);
            $transfer->update(['status' => 'awaiting_payment', 'to_user_id' => $request->user()->id, 'order_id' => $order->id]);

            return $order;
        });

        if ($order->total_cents === 0) {
            $payments->startCheckout($order, app(PaymentGateway::class));
        }

        return response()->json(['data' => new OrderResource(
            $order->fresh(['registrations.race', 'registrations.participant', 'registrations.order', 'registrations.certificate', 'promoCode']),
        )], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Transfer $transfer): array
    {
        return [
            'id' => $transfer->ulid,
            'status' => $transfer->status,
            'to_email' => $transfer->to_email,
            'fee_cents' => $transfer->fee_cents,
            'from_name' => $transfer->fromUser->name,
            'race' => [
                'id' => $transfer->registration->race->ulid,
                'name' => $transfer->registration->race->name,
                'starts_at' => $transfer->registration->race->starts_at->toIso8601String(),
            ],
        ];
    }
}
