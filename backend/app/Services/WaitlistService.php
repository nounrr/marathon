<?php

namespace App\Services;

use App\Models\Participant;
use App\Models\Race;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WaitlistService
{
    public function __construct(private readonly Notifier $notifier) {}

    public function join(User $user, Race $race, Participant $participant): WaitlistEntry
    {
        return DB::transaction(function () use ($user, $race, $participant) {
            $race = Race::whereKey($race->id)->lockForUpdate()->firstOrFail();

            if ($race->remainingPlaces() > 0) {
                throw ValidationException::withMessages(['race_id' => [__('order.race_not_full')]]);
            }

            $existing = $race->waitlistEntries()->where('participant_id', $participant->id)
                ->whereIn('status', ['waiting', 'notified'])->first();
            if ($existing) {
                return $existing;
            }

            return $race->waitlistEntries()->create([
                'participant_id' => $participant->id,
                'user_id' => $user->id,
                'position' => (int) $race->waitlistEntries()->max('position') + 1,
                'status' => 'waiting',
            ]);
        });
    }

    /**
     * Propose chaque place libre à la première personne en attente : elle a 48 heures pour payer.
     */
    public function promote(Race $race): int
    {
        return DB::transaction(function () use ($race) {
            $race = Race::whereKey($race->id)->lockForUpdate()->firstOrFail();
            $free = $race->remainingPlaces();
            $promoted = 0;

            while ($free-- > 0) {
                $entry = $race->waitlistEntries()->where('status', 'waiting')->orderBy('position')->first();
                if ($entry === null) {
                    break;
                }

                $entry->update([
                    'status' => 'notified',
                    'notified_at' => now(),
                    'expires_at' => now()->addHours(config('deuxmers.waitlist_hours')),
                ]);
                $params = [
                    'race' => $race->getTranslation('name', $entry->user->preferredLocale()),
                    'hours' => config('deuxmers.waitlist_hours'),
                ];
                $this->notifier->push($entry->user, 'waitlist_place', $params, ['race_id' => $race->ulid]);
                $this->notifier->mail($entry->user, 'waitlist_place', $params);
                $promoted++;
            }

            return $promoted;
        });
    }

    /**
     * Tâche planifiée : passe à la personne suivante quand les 48 heures sont écoulées.
     */
    public function process(): void
    {
        $raceIds = WaitlistEntry::where('status', 'notified')->where('expires_at', '<=', now())->pluck('race_id')->unique();
        WaitlistEntry::where('status', 'notified')->where('expires_at', '<=', now())->update(['status' => 'expired']);

        Race::whereIn('id', $raceIds)->orWhereHas('waitlistEntries', fn ($query) => $query->where('status', 'waiting'))
            ->get()->each(fn (Race $race) => $this->promote($race));
    }
}
