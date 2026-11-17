<?php

namespace App\Filament\Resources\VolunteerGroups;

use App\Filament\Resources\VolunteerGroups\Pages\ManageVolunteerGroups;
use App\Models\Edition;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\VolunteerService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VolunteerGroupResource extends Resource
{
    protected static ?string $model = VolunteerGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 3;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'groupe';

    protected static ?string $pluralModelLabel = 'Groupes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('edition_id')->label('Édition')->options(fn () => Edition::all()->pluck('name', 'id'))
                ->default(fn () => Edition::current()?->id)->required(),
            Select::make('shift_id')->label('Créneau')->options(fn () => VolunteerShift::all()->pluck('name', 'id'))->required(),
            TextInput::make('name')->label('Nom')->required()->maxLength(120),
            TextInput::make('zone')->label('Zone ou poste')->maxLength(120),
            Textarea::make('description')->label('Description')->columnSpanFull(),
            TextInput::make('meeting_point')->label('Point de rendez-vous (adresse)')->columnSpanFull(),
            TextInput::make('lat')->label('Latitude')->numeric()->minValue(-90)->maxValue(90),
            TextInput::make('lng')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
            TextInput::make('required_count')->label('Bénévoles nécessaires')->numeric()->minValue(1)->default(5)->required(),
            ColorPicker::make('color')->label('Couleur')->default('#13A3A8'),
            Select::make('needed_languages')->label('Langues utiles')->multiple()->options(array_combine(VolunteerProfile::LANGUAGES, VolunteerProfile::LANGUAGES)),
            Select::make('needed_skills')->label('Compétences utiles')->multiple()->options(array_combine(VolunteerProfile::SKILLS, VolunteerProfile::SKILLS)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('Groupe')->searchable(),
                TextColumn::make('shift.name')->label('Créneau'),
                TextColumn::make('zone')->label('Poste'),
                TextColumn::make('lead_names')->label('Responsables')->placeholder('Aucun')
                    ->state(fn (VolunteerGroup $record) => $record->leads()->with('user')->get()->pluck('user.name')->implode(', ')),
                TextColumn::make('coverage')->label('Présents / requis')->badge()
                    ->state(fn (VolunteerGroup $record) => $record->coverage()['present'].' / '.$record->required_count
                        .' ('.$record->coverage()['assigned'].' affectés)')
                    ->color(fn (VolunteerGroup $record) => ['green' => 'success', 'orange' => 'warning', 'red' => 'danger'][$record->coverage()['level']]),
            ])
            ->recordActions([
                Action::make('addMembers')->label('Ajouter des bénévoles')->icon(Heroicon::OutlinedUserPlus)
                    ->modalDescription('Les candidats sont classés selon leurs disponibilités, leurs langues et leurs compétences. Cochez ceux à ajouter.')
                    ->schema(fn (VolunteerGroup $record) => [
                        CheckboxList::make('profiles')->label('Suggestions')->required()->searchable()
                            ->options(app(VolunteerService::class)->suggest($record, 50)->mapWithKeys(fn (array $row) => [
                                $row['profile']->id => $row['profile']->user->name.' — score '.$row['score'],
                            ]))
                            ->descriptions(app(VolunteerService::class)->suggest($record, 50)->mapWithKeys(fn (array $row) => [
                                $row['profile']->id => implode(' · ', $row['reasons']) ?: 'Aucun critère en commun',
                            ])),
                    ])
                    ->action(function (VolunteerGroup $record, array $data) {
                        $service = app(VolunteerService::class);
                        $added = 0;
                        foreach (VolunteerProfile::whereIn('id', $data['profiles'])->get() as $profile) {
                            try {
                                $service->addMember($record, $profile);
                                $added++;
                            } catch (DomainException $exception) {
                                Notification::make()->title($exception->getMessage())->danger()->send();
                            }
                        }
                        Notification::make()->title("$added bénévole(s) ajouté(s)")->success()->send();
                    }),
                Action::make('leads')->label('Responsables')->icon(Heroicon::OutlinedStar)
                    ->fillForm(fn (VolunteerGroup $record) => ['leads' => $record->leads()->pluck('volunteer_profiles.id')->all()])
                    ->schema(fn (VolunteerGroup $record) => [
                        Select::make('leads')->label('Responsables du groupe')->multiple()
                            ->options($record->members()->with('user')->get()->pluck('user.name', 'id')),
                    ])
                    ->action(function (VolunteerGroup $record, array $data) {
                        $service = app(VolunteerService::class);
                        foreach ($record->members as $member) {
                            $role = in_array($member->id, array_map('intval', $data['leads'] ?? []), true) ? 'lead' : 'member';
                            if ($member->membership->role !== $role) {
                                $service->setRole($record, $member, $role);
                            }
                        }
                        Notification::make()->title('Responsables mis à jour')->success()->send();
                    }),
                Action::make('removeMember')->label('Retirer un bénévole')->icon(Heroicon::OutlinedUserMinus)->color('gray')
                    ->schema(fn (VolunteerGroup $record) => [
                        Select::make('profile')->label('Bénévole')->required()->options($record->members()->with('user')->get()->pluck('user.name', 'id')),
                    ])
                    ->action(function (VolunteerGroup $record, array $data) {
                        app(VolunteerService::class)->removeMember($record, VolunteerProfile::findOrFail($data['profile']));
                        Notification::make()->title('Bénévole retiré du groupe')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVolunteerGroups::route('/')];
    }
}
