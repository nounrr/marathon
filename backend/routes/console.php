<?php

use App\Enums\RegistrationStatus;
use App\Models\ChatChannel;
use App\Models\Edition;
use App\Models\MedicalCertificate;
use App\Models\Message;
use App\Models\Race;
use App\Models\Registration;
use App\Models\VolunteerProfile;
use App\Services\Notifier;
use App\Services\OrderService;
use App\Services\PostService;
use App\Services\VolunteerService;
use App\Services\WaitlistService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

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

Artisan::command('posts:publish-due', function (PostService $posts) {
    $this->info($posts->publishDue().' publication(s) envoyée(s).');
})->purpose('Publie les publications programmées et archive celles qui ont expiré');

Artisan::command('reminders:bib-pickup', function (Notifier $notifier) {
    $edition = Edition::current();
    if ($edition === null || ! now(config('deuxmers.timezone'))->isSameDay($edition->starts_on->copy()->subDay())) {
        return;
    }
    $userIds = Registration::where('status', RegistrationStatus::Confirmed)->whereNull('kit_collected_at')
        ->whereHas('race', fn ($race) => $race->where('edition_id', $edition->id))->pluck('user_id')->unique()->values()->all();
    $notifier->push($userIds, 'bib_pickup', [], [], 'reminders');
    $this->info(count($userIds).' rappel(s) de retrait des dossards.');
})->purpose('Rappel automatique du retrait des dossards (J-1)');

Artisan::command('data:purge', function () {
    $retention = config('deuxmers.retention');

    // Certificats médicaux : supprimés 3 mois après l'édition.
    $certificates = MedicalCertificate::whereNotNull('file_path')
        ->whereHas('registration.race.edition', fn ($edition) => $edition->where('ends_on', '<', now()->subMonths($retention['certificates_months'])))->get();
    foreach ($certificates as $certificate) {
        Storage::disk('local')->delete($certificate->file_path);
        $certificate->update(['file_path' => null]);
    }

    // Salons de groupe : lecture seule 30 jours après l'événement.
    $archived = ChatChannel::where('type', 'group')->where('is_archived', false)
        ->whereHas('group.edition', fn ($edition) => $edition->where('ends_on', '<', now()->subDays($retention['group_channel_archive_days'])))
        ->update(['is_archived' => true, 'archived_at' => now()]);

    // Messages de chat : supprimés 6 mois après leur envoi.
    $messages = Message::where('created_at', '<', now()->subMonths($retention['chat_months']))->get();
    foreach ($messages as $message) {
        if ($message->attachment_path) {
            Storage::disk('local')->delete($message->attachment_path);
        }
        $message->delete();
    }

    $this->info("{$certificates->count()} certificat(s), {$messages->count()} message(s) supprimés, $archived salon(s) archivé(s).");
})->purpose('Applique la politique de conservation des données personnelles');

Schedule::command('posts:publish-due')->everyMinute()->withoutOverlapping();
Schedule::command('reminders:bib-pickup')->dailyAt('10:00')->timezone('Africa/Casablanca');
Schedule::command('data:purge')->dailyAt('03:30')->timezone('Africa/Casablanca');
Schedule::command('orders:release-expired')->everyMinute()->withoutOverlapping();
Schedule::command('waitlist:process')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('certificates:remind')->dailyAt('09:00')->timezone('Africa/Casablanca');
