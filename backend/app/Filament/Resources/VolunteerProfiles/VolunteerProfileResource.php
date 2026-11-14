<?php

namespace App\Filament\Resources\VolunteerProfiles;

use App\Filament\Resources\VolunteerProfiles\Pages\ManageVolunteerProfiles;
use App\Models\VolunteerProfile;
use App\Services\VolunteerService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class VolunteerProfileResource extends Resource
{
    protected static ?string $model = VolunteerProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'bénévole';

    protected static ?string $pluralModelLabel = 'Bénévoles';

    public const STATUS_LABELS = ['applied' => 'Candidature', 'approved' => 'Approuvé', 'rejected' => 'Refusé', 'assigned' => 'Dans un groupe'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user', 'shifts', 'groups');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextEntry::make('user.name')->label('Nom'),
            TextEntry::make('user.email')->label('Email'),
            TextEntry::make('user.phone')->label('Téléphone')->placeholder('—'),
            TextEntry::make('birth_date')->label('Date de naissance')->date('d/m/Y'),
            TextEntry::make('tshirt_size')->label('T-shirt'),
            TextEntry::make('diet')->label('Régime alimentaire')->placeholder('—'),
            TextEntry::make('languages')->label('Langues')->badge(),
            TextEntry::make('skills')->label('Compétences')->badge()->placeholder('—'),
            TextEntry::make('emergency')->label('Contact d\'urgence')
                ->state(fn (VolunteerProfile $record) => implode(' — ', array_filter($record->emergency_contact ?? []))),
            TextEntry::make('shift_names')->label('Créneaux choisis')->state(fn (VolunteerProfile $record) => $record->shifts->pluck('name')->all())->badge(),
            TextEntry::make('group_names')->label('Groupes')->state(fn (VolunteerProfile $record) => $record->groups->pluck('name')->all())->badge()->placeholder('—'),
            TextEntry::make('points')->label('Points'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Nom')->searchable(),
                TextColumn::make('user.email')->label('Email')->searchable(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => ['applied' => 'warning', 'approved' => 'info', 'assigned' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('languages')->label('Langues')->badge(),
                TextColumn::make('skills')->label('Compétences')->badge(),
                TextColumn::make('groups.name')->label('Groupes')->badge(),
                TextColumn::make('points')->label('Points')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(self::STATUS_LABELS)])
            ->recordActions([
                ViewAction::make()->label('Profil'),
                Action::make('approve')->label('Approuver')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (VolunteerProfile $record) => in_array($record->status, ['applied', 'rejected'], true))
                    ->action(function (VolunteerProfile $record) {
                        app(VolunteerService::class)->approve($record);
                        Notification::make()->title('Candidature approuvée')->success()->send();
                    }),
                Action::make('reject')->label('Refuser')->icon(Heroicon::OutlinedXCircle)->color('danger')->requiresConfirmation()
                    ->visible(fn (VolunteerProfile $record) => $record->status !== 'rejected')
                    ->action(function (VolunteerProfile $record) {
                        app(VolunteerService::class)->reject($record);
                        Notification::make()->title('Candidature refusée')->success()->send();
                    }),
                Action::make('certificate')->label('Générer l\'attestation')->icon(Heroicon::OutlinedAcademicCap)
                    ->visible(fn (VolunteerProfile $record) => $record->status === 'assigned')
                    ->action(function (VolunteerProfile $record) {
                        $certificate = app(VolunteerService::class)->issueCertificate($record);
                        Notification::make()->title($certificate ? 'Attestation envoyée' : 'Aucun pointage : pas d\'attestation')
                            ->{$certificate ? 'success' : 'warning'}()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVolunteerProfiles::route('/')];
    }
}
