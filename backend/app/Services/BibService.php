<?php

namespace App\Services;

use App\Models\Race;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Attribution des numéros de dossard, dans la plage définie pour chaque course.
 */
class BibService
{
    public function assign(Registration $registration): void
    {
        DB::transaction(function () use ($registration) {
            $race = Race::whereKey($registration->race_id)->lockForUpdate()->firstOrFail();

            if ($registration->bib_number === null) {
                $registration->bib_number = $this->nextFree($race);
            }
            $registration->start_wave = $this->wave($race, $registration->target_time);
            $registration->save();
        });
    }

    private function nextFree(Race $race): int
    {
        $used = Registration::withTrashed()->where('race_id', $race->id)->whereNotNull('bib_number')
            ->pluck('bib_number')->flip();

        for ($number = $race->bib_from; $number <= $race->bib_to; $number++) {
            if (! $used->has($number)) {
                return $number;
            }
        }

        throw new RuntimeException("Plus de dossard libre pour la course {$race->slug}.");
    }

    /**
     * Sas de départ selon l'allure visée (minutes par kilomètre). Pas de sas pour les enfants.
     */
    public function wave(Race $race, ?string $targetTime): ?string
    {
        if ($race->is_kids) {
            return null;
        }
        if (! $targetTime) {
            return 'D';
        }

        $parts = array_map('intval', explode(':', $targetTime)) + [0, 0, 0];
        $minutes = $parts[0] * 60 + $parts[1] + $parts[2] / 60;
        $pace = $minutes / max(0.1, $race->distance_m / 1000);

        return match (true) {
            $pace < 4.3 => 'A',
            $pace < 5.3 => 'B',
            $pace < 6.3 => 'C',
            default => 'D',
        };
    }
}
