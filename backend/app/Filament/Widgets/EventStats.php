<?php

namespace App\Filament\Widgets;

use App\Enums\CertificateStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Support\Fields;
use App\Models\Edition;
use App\Models\HelpAlert;
use App\Models\MedicalCertificate;
use App\Models\Payment;
use App\Models\Race;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Tableau de bord : inscrits par course, paiements du jour, certificats en attente, alertes.
 */
class EventStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $today = now(config('deuxmers.timezone'))->startOfDay()->utc();
        $races = Edition::current()?->races()->orderBy('starts_at')->get() ?? collect();

        $stats = $races->map(function (Race $race) {
            $registered = $race->registrations()->whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Confirmed])->count();

            return Stat::make($race->name, $registered.' / '.$race->capacity)
                ->description('inscrits')->color($registered >= $race->capacity ? 'danger' : 'success');
        })->all();

        $stats[] = Stat::make('Paiements du jour', Fields::formatMoney((int) Payment::where('status', PaymentStatus::Paid)->where('paid_at', '>=', $today)->sum('amount_cents')))
            ->description(Payment::where('status', PaymentStatus::Paid)->where('paid_at', '>=', $today)->count().' paiement(s)');
        $stats[] = Stat::make('Certificats en attente', (string) MedicalCertificate::where('status', CertificateStatus::Uploaded)->count())
            ->description('à valider')->color('warning');
        $stats[] = Stat::make('Alertes « Besoin d\'aide »', (string) HelpAlert::whereNull('resolved_at')->count())
            ->description('non traitées')->color('danger');

        return $stats;
    }
}
