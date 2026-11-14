<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Registration;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exports du panneau d'administration (réservés aux admins).
 */
class ExportController extends Controller
{
    /**
     * Inscriptions payées ou confirmées, pour le chronométrage (CSV ou Excel).
     */
    public function registrations(Request $request, string $format): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $rows = Registration::whereIn('status', [RegistrationStatus::Paid, RegistrationStatus::Confirmed])
            ->when($request->query('race'), fn ($query, $race) => $query->where('race_id', $race))
            ->with('race', 'participant', 'user')->orderBy('race_id')->orderBy('bib_number')->get()
            ->map(fn (Registration $registration) => [
                $registration->bib_number,
                $registration->participant->last_name,
                $registration->participant->first_name,
                $registration->participant->gender,
                $registration->participant->birth_date?->format('Y-m-d'),
                $registration->participant->nationality,
                $registration->participant->club,
                $registration->race->getTranslation('name', 'fr'),
                $registration->start_wave,
                $registration->tshirt_size,
                $registration->status->value,
                $registration->kit_collected_at?->format('Y-m-d H:i'),
                $registration->user->email,
                $registration->user->phone,
            ]);

        return $this->download('inscriptions-'.now()->format('Ymd-Hi').'.'.$format, $format, [
            'Dossard', 'Nom', 'Prénom', 'Sexe', 'Date de naissance', 'Nationalité', 'Club', 'Course', 'Sas', 'T-shirt', 'Statut', 'Kit remis', 'Email', 'Téléphone',
        ], $rows->all());
    }

    /**
     * Statistiques des publications, pour les rapports aux sponsors.
     */
    public function posts(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $rows = Post::orderByDesc('id')->get()->map(function (Post $post) {
            $stats = $post->stats();

            return [
                $post->getTranslation('title', 'fr'), $post->type, $post->sponsor_name, $post->status,
                $post->published_at?->timezone(config('deuxmers.timezone'))->format('Y-m-d H:i'),
                $post->recipients_count, $stats['delivered'], $stats['viewed'], $stats['clicked'],
            ];
        });

        return $this->download('publications-'.now()->format('Ymd-Hi').'.csv', 'csv', [
            'Titre', 'Type', 'Sponsor', 'Statut', 'Publiée le', 'Destinataires', 'Notifications livrées', 'Vues', 'Clics',
        ], $rows->all());
    }

    /**
     * @param  list<string>  $headings
     * @param  list<list<mixed>>  $rows
     */
    private function download(string $name, string $format, array $headings, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($format, $headings, $rows) {
            $writer = $format === 'xlsx' ? new XlsxWriter : new CsvWriter;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headings));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($value) => $value ?? '', $row)));
            }
            $writer->close();
        }, $name, ['Content-Type' => $format === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8']);
    }
}
