<?php

namespace App\Filament\Resources\Registrations;

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\Registrations\Pages\ManageRegistrations;
use App\Models\Participant;
use App\Models\Race;
use App\Models\Registration;
use App\Services\RegistrationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\URL;
use UnitEnum;

class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Inscriptions';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'inscription';

    protected static ?string $pluralModelLabel = 'Inscriptions';

    public const STATUS_LABELS = [
        'draft' => 'Brouillon', 'pending_payment' => 'En attente de paiement', 'paid' => 'Payée', 'confirmed' => 'Confirmée',
        'cancelled' => 'Annulée', 'refunded' => 'Remboursée', 'transferred' => 'Transférée',
    ];

    public const CERTIFICATE_LABELS = ['uploaded' => 'À valider', 'approved' => 'Validé', 'rejected' => 'Refusé'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('race', 'participant', 'certificate', 'order', 'user');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextEntry::make('participant_name')->label('Participant')->state(fn (Registration $record) => $record->participant->fullName()),
            TextEntry::make('participant.birth_date')->label('Date de naissance')->date('d/m/Y'),
            TextEntry::make('participant.nationality')->label('Nationalité'),
            TextEntry::make('race.name')->label('Course'),
            TextEntry::make('bib_number')->label('Dossard')->placeholder('Non attribué'),
            TextEntry::make('start_wave')->label('Sas')->placeholder('—'),
            TextEntry::make('user.name')->label('Compte'),
            TextEntry::make('user.email')->label('Email'),
            TextEntry::make('user.phone')->label('Téléphone')->placeholder('—'),
            TextEntry::make('tshirt_size')->label('T-shirt')->placeholder('—'),
            TextEntry::make('target_time')->label('Temps visé')->placeholder('—'),
            TextEntry::make('participant.club')->label('Club')->placeholder('—'),
            TextEntry::make('emergency')->label('Contact d\'urgence')->placeholder('—')
                ->state(fn (Registration $record) => implode(' — ', array_filter($record->participant->emergency_contact ?? []))),
            TextEntry::make('parental_consent_name')->label('Autorisation parentale signée par')->placeholder('—'),
            TextEntry::make('parental_consent_at')->label('Le')->dateTime('d/m/Y H:i')->placeholder('—'),
            TextEntry::make('certificate.reject_reason')->label('Motif du refus du certificat')->placeholder('—')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('bib_number')->label('Dossard')->sortable()->searchable()->placeholder('—'),
                TextColumn::make('participant.last_name')->label('Nom')->searchable(),
                TextColumn::make('participant.first_name')->label('Prénom')->searchable(),
                TextColumn::make('race.name')->label('Course'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (RegistrationStatus $state) => self::STATUS_LABELS[$state->value])
                    ->color(fn (RegistrationStatus $state) => match ($state) {
                        RegistrationStatus::Confirmed => 'success',
                        RegistrationStatus::Paid => 'info',
                        RegistrationStatus::PendingPayment => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('certificate.status')->label('Certificat')->badge()->placeholder('Manquant')
                    ->formatStateUsing(fn (CertificateStatus $state) => self::CERTIFICATE_LABELS[$state->value])
                    ->color(fn (CertificateStatus $state) => match ($state) {
                        CertificateStatus::Approved => 'success',
                        CertificateStatus::Rejected => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('participant.nationality')->label('Pays'),
                TextColumn::make('kit_collected_at')->label('Kit remis')->dateTime('d/m H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('race_id')->label('Course')->options(fn () => Race::all()->pluck('name', 'id')),
                SelectFilter::make('status')->label('Statut')->options(self::STATUS_LABELS),
                SelectFilter::make('certificate')->label('Certificat')
                    ->options(self::CERTIFICATE_LABELS + ['missing' => 'Manquant'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'missing' => $query->doesntHave('certificate'),
                        default => $query->whereHas('certificate', fn (Builder $certificate) => $certificate->where('status', $data['value'])),
                    }),
                SelectFilter::make('country')->label('Pays')
                    ->options(fn () => Participant::whereNotNull('nationality')->distinct()->orderBy('nationality')->pluck('nationality', 'nationality'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('participant', fn (Builder $participant) => $participant->where('nationality', $data['value']))
                        : $query),
            ])
            ->recordActions([
                ViewAction::make()->label('Fiche'),
                Action::make('certificateFile')->label('Voir le certificat')->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                    ->visible(fn (Registration $record) => filled($record->certificate?->file_path))
                    ->url(fn (Registration $record) => URL::temporarySignedRoute('files.certificate', now()->addMinutes(10), ['certificate' => $record->certificate->ulid]))
                    ->openUrlInNewTab(),
                Action::make('approveCertificate')->label('Valider le certificat')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (Registration $record) => $record->certificate?->status === CertificateStatus::Uploaded)
                    ->requiresConfirmation()
                    ->action(function (Registration $record) {
                        app(RegistrationService::class)->approveCertificate($record->certificate, auth()->user());
                        Notification::make()->title('Certificat validé')->success()->send();
                    }),
                Action::make('rejectCertificate')->label('Refuser le certificat')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->visible(fn (Registration $record) => in_array($record->certificate?->status, [CertificateStatus::Uploaded, CertificateStatus::Approved], true)
                        && $record->status !== RegistrationStatus::Confirmed)
                    ->schema([Textarea::make('reason')->label('Motif (envoyé au coureur)')->required()->maxLength(255)])
                    ->action(function (Registration $record, array $data) {
                        app(RegistrationService::class)->rejectCertificate($record->certificate, auth()->user(), $data['reason']);
                        Notification::make()->title('Certificat refusé, le coureur est prévenu')->success()->send();
                    }),
            ])
            ->headerActions([
                Action::make('export')->label('Exporter pour le chronométrage')->icon(Heroicon::OutlinedArrowDownTray)
                    ->schema([
                        Select::make('race')->label('Course')->options(fn () => Race::all()->pluck('name', 'id'))->placeholder('Toutes les courses'),
                        Select::make('format')->label('Format')->options(['csv' => 'CSV', 'xlsx' => 'Excel'])->default('xlsx')->required(),
                    ])
                    ->action(fn (array $data) => redirect()->route('admin.exports.registrations', ['format' => $data['format'], 'race' => $data['race']])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRegistrations::route('/')];
    }
}
