<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Race;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Payments\CallbackResult;
use App\Payments\CmiGateway;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentService
{
    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly WaitlistService $waitlist,
        private readonly Notifier $notifier,
    ) {}

    /**
     * Démarre le paiement en ligne. Renvoie null si le panier est gratuit (code promo de 100 %).
     */
    public function startCheckout(Order $order, PaymentGateway $gateway): ?string
    {
        if (! $order->isPayable()) {
            throw new DomainException(__('order.not_payable'));
        }

        if ($order->total_cents === 0) {
            $this->recordPaid($order, 'free', null, null);

            return null;
        }

        $payment = $order->payments()->create([
            'gateway' => $gateway->name(),
            'amount_cents' => $order->total_cents,
            'status' => PaymentStatus::Pending,
        ]);

        return $gateway->createCheckout($order, $payment);
    }

    /**
     * Traite le callback serveur de la banque. Idempotent : un paiement n'est jamais traité deux fois.
     */
    public function handleCallback(CallbackResult $result): bool
    {
        if (! $result->verified || $result->paymentUlid === null) {
            return false;
        }

        return DB::transaction(function () use ($result) {
            $payment = Payment::where('ulid', $result->paymentUlid)->lockForUpdate()->first();

            if ($payment === null) {
                return false;
            }
            if ($payment->status === PaymentStatus::Paid) {
                return true;
            }
            if (! $result->success || $result->amountCents !== $payment->amount_cents) {
                $payment->update(['status' => PaymentStatus::Failed, 'payload' => $result->payload]);

                return false;
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'gateway_ref' => $result->gatewayRef,
                'payload' => $result->payload,
                'paid_at' => now(),
            ]);
            $this->fulfil($payment->order);

            return true;
        });
    }

    /**
     * Paiement en espèces enregistré par un admin, avec la référence du reçu.
     */
    public function payCash(Order $order, string $receiptRef, User $admin): Payment
    {
        if (! in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Expired], true)) {
            throw new DomainException(__('order.not_payable'));
        }

        $payment = $this->recordPaid($order, 'cash', $receiptRef, $admin);

        activity('payments')->causedBy($admin)->performedOn($payment)->event('cash')
            ->withProperties(['order' => $order->ulid, 'receipt' => $receiptRef, 'amount_cents' => $payment->amount_cents])
            ->log('Paiement en espèces enregistré');

        return $payment;
    }

    private function recordPaid(Order $order, string $gateway, ?string $ref, ?User $admin): Payment
    {
        return DB::transaction(function () use ($order, $gateway, $ref, $admin) {
            $payment = $order->payments()->create([
                'gateway' => $gateway,
                'amount_cents' => $order->total_cents,
                'status' => PaymentStatus::Paid,
                'gateway_ref' => $ref,
                'paid_at' => now(),
                'handled_by' => $admin?->id,
            ]);
            $this->fulfil($order);

            return $payment;
        });
    }

    /**
     * Le panier est payé : inscriptions payées, transfert terminé, reçu envoyé.
     */
    public function fulfil(Order $order): void
    {
        $order->load('registrations.race', 'registrations.participant', 'registrations.certificate', 'registrations.transfer.registration', 'user');
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

        if ($order->promoCode) {
            $order->promoCode()->increment('used_count');
        }

        foreach ($order->registrations as $registration) {
            if (! in_array($registration->status, [RegistrationStatus::PendingPayment, RegistrationStatus::Cancelled], true)) {
                continue;
            }

            $registration->status = RegistrationStatus::Paid;

            if ($registration->transfer) {
                $previous = $registration->transfer->registration;
                $bib = $previous->bib_number;
                if ($previous->certificate?->file_path) {
                    Storage::disk('local')->delete($previous->certificate->file_path);
                }
                $previous->certificate()->delete();
                $previous->update(['status' => RegistrationStatus::Transferred, 'bib_number' => null]);
                $registration->bib_number = $bib;
                $registration->transfer->update(['status' => 'completed']);
                $this->notifier->push($registration->transfer->fromUser, 'transfer_done', [], ['registration_id' => $previous->ulid]);
            }

            $registration->save();

            WaitlistEntry::where('race_id', $registration->race_id)->where('participant_id', $registration->participant_id)
                ->whereIn('status', ['waiting', 'notified'])->update(['status' => 'converted']);

            $this->registrations->confirmIfReady($registration);
        }

        $this->sendReceipt($order);
    }

    private function sendReceipt(Order $order): void
    {
        $path = 'receipts/'.$order->ulid.'.pdf';
        $locale = in_array($order->user->preferredLocale(), ['en', 'es'], true) ? $order->user->preferredLocale() : 'fr';

        Storage::disk('local')->put($path, Pdf::loadView('pdf.receipt', [
            'order' => $order->fresh(['registrations.race', 'registrations.participant', 'payments', 'user']),
            'locale' => $locale,
        ])->output());
        $order->update(['receipt_path' => $path]);

        $params = ['amount' => number_format($order->total_cents / 100, 2, ',', ' '), 'order' => $order->ulid];
        $this->notifier->mail($order->user, 'registration_paid', $params, ['disk' => 'local', 'path' => $path, 'name' => 'recu-'.$order->ulid.'.pdf']);
        $this->notifier->push($order->user, 'registration_paid', $params, ['order_id' => $order->ulid]);
    }

    /**
     * Remboursement fait par un admin. Tout est journalisé.
     *
     * @param  bool  $manual  true si le remboursement a déjà été fait à la main (back-office CMI, espèces)
     */
    public function refund(Payment $payment, User $admin, bool $manual = false, ?string $note = null): void
    {
        if ($payment->status !== PaymentStatus::Paid) {
            throw new DomainException(__('order.not_refundable'));
        }

        $gateway = match ($payment->gateway) {
            'cmi' => app(CmiGateway::class),
            'fake' => app(FakeGateway::class),
            default => null,
        };

        if (! $manual && $gateway !== null && ! $gateway->refund($payment)) {
            throw new DomainException(__('order.refund_manual_required'));
        }

        $raceIds = DB::transaction(function () use ($payment, $admin) {
            $payment->update(['status' => PaymentStatus::Refunded, 'refunded_at' => now(), 'handled_by' => $admin->id]);
            $order = $payment->order;
            $order->update(['status' => OrderStatus::Refunded]);

            $raceIds = [];
            foreach ($order->registrations as $registration) {
                if ($registration->isActive()) {
                    $registration->update(['status' => RegistrationStatus::Refunded, 'bib_number' => null]);
                    $raceIds[] = $registration->race_id;
                }
            }

            return $raceIds;
        });

        activity('payments')->causedBy($admin)->performedOn($payment)->event('refund')
            ->withProperties(['order' => $payment->order->ulid, 'amount_cents' => $payment->amount_cents, 'manual' => $manual, 'note' => $note])
            ->log('Remboursement');

        $this->notifier->push($payment->order->user, 'refund', ['amount' => number_format($payment->amount_cents / 100, 2, ',', ' ')]);
        Race::whereIn('id', $raceIds)->get()->each(fn (Race $race) => $this->waitlist->promote($race));
    }
}
