<?php

use App\Enums\RegistrationStatus;
use App\Models\Edition;
use App\Models\Race;
use App\Models\Registration;
use App\Models\VolunteerProfile;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Services\VolunteerService;
use App\Services\WaitlistService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tâches planifiées
|--------------------------------------------------------------------------
*/

Artisan::command('orders:release-expired', function (OrderService $orders, WaitlistService $waitlist) {
    $raceIds = $orders->releaseExpired();
    Race::whereIn('id', $raceIds)->get()->each(fn (Race $race) => $waitlist->promote($race));
    $this->info(count($raceIds).' course(s) avec des places libérées.');
})->purpose('Libère les places des paniers non payés après 20 minutes');

Artisan::command('waitlist:process', function (WaitlistService $waitlist) {
    $waitlist->process();
})->purpose('Liste d\'attente : passe à la personne suivante après 48 heures');

Artisan::command('certificates:remind', function (Notifier $notifier) {
    $days = config('deuxmers.certificate_reminder_days');
    $count = 0;

    Registration::where('status', RegistrationStatus::Paid)
        ->whereHas('race', fn ($race) => $race->where('requires_certificate', true)->where('starts_at', '>', now()))
        ->where(fn ($query) => $query->doesntHave('certificate')->orWhereHas('certificate', fn ($c) => $c->where('status', 'rejected')))
        ->with('race', 'user')->get()
        ->each(function (Registration $registration) use ($days, $notifier, &$count) {
            $left = (int) now()->startOfDay()->diffInDays($registration->race->starts_at->copy()->startOfDay());
            if (! in_array($left, $days, true)) {
                return;
            }
            $params = ['days' => $left, 'race' => $registration->race->getTranslation('name', $registration->user->preferredLocale())];
            $notifier->push($registration->user, 'certificate_reminder', $params, ['registration_id' => $registration->ulid], 'reminders');
            $notifier->mail($registration->user, 'certificate_reminder', $params);
            $count++;
        });

    $this->info("$count rappel(s) envoyé(s).");
})->purpose('Rappels de certificat médical manquant (J-30, J-14, J-7)');

Artisan::command('volunteers:issue-certificates', function (VolunteerService $volunteers) {
    $edition = Edition::current();
    $count = 0;
    VolunteerProfile::where('edition_id', $edition?->id)->where('status', 'assigned')->get()
        ->each(function ($profile) use ($volunteers, &$count) {
            $count += $volunteers->issueCertificate($profile) ? 1 : 0;
        });
    $this->info("$count attestation(s) générée(s).");
})->purpose('Après l\'événement : attestations PDF et points des bénévoles');

Schedule::command('orders:release-expired')->everyMinute()->withoutOverlapping();
Schedule::command('waitlist:process')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('certificates:remind')->dailyAt('09:00')->timezone('Africa/Casablanca');
