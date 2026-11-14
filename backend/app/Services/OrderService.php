<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Order;
use App\Models\Participant;
use App\Models\PromoCode;
use App\Models\Race;
use App\Models\Registration;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Crée le panier et réserve les places pendant le paiement.
     *
     * @param  array{items: list<array<string, mixed>>, promo_code?: string|null}  $data
     */
    public function create(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $items = array_values($data['items']);
            $races = Race::whereIn('ulid', array_column($items, 'race_id'))->lockForUpdate()
                ->with('prices', 'edition')->get()->keyBy('ulid');
            $participants = $user->participants()->whereIn('ulid', array_column($items, 'participant_id'))->get()->keyBy('ulid');

            $errors = [];
            $lines = [];
            $taken = [];

            foreach ($items as $index => $item) {
                $race = $races->get($item['race_id']);
                $participant = $participants->get($item['participant_id']);
                $error = $this->checkItem($race, $participant, $item, $taken);

                if ($error !== null) {
                    $errors["items.$index.{$error[0]}"] = [$error[1]];

                    continue;
                }

                $taken[$race->id][] = $participant->id;
                $optionKeys = array_values(array_unique($item['options'] ?? []));
                $optionsCents = array_sum(array_map(fn ($key) => (int) $race->option($key)['price_cents'], $optionKeys));
                $minor = $participant->ageOn($race->starts_at) < 18;

                $lines[] = [
                    'race' => $race,
                    'attributes' => [
                        'user_id' => $user->id,
                        'race_id' => $race->id,
                        'participant_id' => $participant->id,
                        'status' => RegistrationStatus::PendingPayment,
                        'price_cents' => $race->currentPrice()->amount_cents + $optionsCents,
                        'target_time' => $item['target_time'] ?? null,
                        'tshirt_size' => $item['tshirt_size'] ?? null,
                        'options' => $optionKeys,
                        'parental_consent_at' => $minor ? now() : null,
                        'parental_consent_name' => $minor ? $item['parental_consent_name'] : null,
                    ],
                ];
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $subtotal = array_sum(array_map(fn ($line) => $line['attributes']['price_cents'], $lines));
            [$promo, $discount] = $this->applyPromo($data['promo_code'] ?? null, $lines);

            $order = Order::create([
                'user_id' => $user->id,
                'kind' => 'registration',
                'total_cents' => $subtotal - $discount,
                'discount_cents' => $discount,
                'promo_code_id' => $promo?->id,
                'status' => OrderStatus::PendingPayment,
                'expires_at' => now()->addMinutes(config('deuxmers.reservation_minutes')),
                'terms_accepted_at' => now(),
            ]);

            foreach ($lines as $line) {
                $order->registrations()->create($line['attributes']);
            }

            return $order->load('registrations.race', 'registrations.participant');
        });
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<int, list<int>>  $taken
     * @return array{string, string}|null champ en erreur et message
     */
    private function checkItem(?Race $race, ?Participant $participant, array $item, array $taken): ?array
    {
        if ($participant === null) {
            return ['participant_id', __('order.participant_invalid')];
        }
        if ($race === null || ! $race->edition->is_current) {
            return ['race_id', __('order.race_invalid')];
        }
        if (! $race->isRegistrationOpen() || $race->currentPrice() === null) {
            return ['race_id', __('order.registration_closed')];
        }
        if (in_array($participant->id, $taken[$race->id] ?? [], true) || $this->alreadyRegistered($race, $participant)) {
            return ['participant_id', __('order.already_registered')];
        }

        $error = $this->checkEligibility($race, $participant, $item);
        if ($error !== null) {
            return $error;
        }

        foreach ($item['options'] ?? [] as $key) {
            if ($race->option($key) === null) {
                return ['options', __('order.option_invalid')];
            }
        }

        if ($race->occupiedCount($participant->id) + count($taken[$race->id] ?? []) >= $race->capacity) {
            return ['race_id', __('order.race_full')];
        }

        return null;
    }

    /**
     * Âge contrôlé côté serveur selon les limites de la course, et autorisation parentale pour un mineur.
     *
     * @param  array<string, mixed>  $item
     * @return array{string, string}|null
     */
    public function checkEligibility(Race $race, Participant $participant, array $item): ?array
    {
        if ($participant->birth_date === null) {
            return ['participant_id', __('order.birth_date_missing')];
        }

        $age = $participant->ageOn($race->starts_at);
        if ($age < $race->min_age || ($race->max_age !== null && $age > $race->max_age)) {
            return ['participant_id', __('order.age_not_allowed', ['min' => $race->min_age, 'max' => $race->max_age ?? 99])];
        }
        if ($age < 18 && (empty($item['parental_consent']) || empty($item['parental_consent_name']))) {
            return ['parental_consent', __('order.parental_consent_required')];
        }

        return null;
    }

    public function alreadyRegistered(Race $race, Participant $participant): bool
    {
        return Registration::where('race_id', $race->id)->where('participant_id', $participant->id)
            ->where(function ($query) {
                $query->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Confirmed])
                    ->orWhere(fn ($pending) => $pending->where('status', RegistrationStatus::PendingPayment)
                        ->whereHas('order', fn ($order) => $order->where('expires_at', '>', now())));
            })->exists();
    }

    /**
     * @param  list<array{race: Race, attributes: array<string, mixed>}>  $lines
     * @return array{PromoCode|null, int}
     */
    private function applyPromo(?string $code, array $lines): array
    {
        if ($code === null || trim($code) === '') {
            return [null, 0];
        }

        $promo = PromoCode::where('code', strtoupper(trim($code)))->lockForUpdate()->first();
        $eligible = $promo?->isUsable()
            ? array_sum(array_map(fn ($line) => $promo->appliesTo($line['race']) ? $line['attributes']['price_cents'] : 0, $lines))
            : 0;

        if ($eligible === 0) {
            throw ValidationException::withMessages(['promo_code' => [__('order.promo_invalid')]]);
        }

        return [$promo, $promo->discountFor($eligible)];
    }

    /**
     * Libère les places des paniers non payés à temps (tâche planifiée).
     *
     * @return list<int> identifiants des courses où des places se sont libérées
     */
    public function releaseExpired(): array
    {
        $raceIds = [];

        Order::where('status', OrderStatus::PendingPayment)->where('expires_at', '<=', now())
            ->with('registrations')->get()
            ->each(function (Order $order) use (&$raceIds) {
                DB::transaction(function () use ($order, &$raceIds) {
                    $order->update(['status' => OrderStatus::Expired]);

                    foreach ($order->registrations as $registration) {
                        $registration->update(['status' => RegistrationStatus::Cancelled]);
                        $raceIds[] = $registration->race_id;
                    }

                    Transfer::where('order_id', $order->id)->where('status', 'awaiting_payment')
                        ->update(['status' => 'pending', 'order_id' => null, 'to_user_id' => null]);
                });
            });

        return array_values(array_unique($raceIds));
    }
}
