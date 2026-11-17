<?php

namespace App\Filament\Resources\Races;

use App\Enums\Role;
use App\Filament\Resources\Races\Pages\ManageRaces;
use App\Filament\Support\Fields;
use App\Models\Edition;
use App\Models\Race;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RaceResource extends Resource
{
    protected static ?string $model = Race::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = 'Événement';

    protected static ?int $navigationSort = 2;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'course';

    protected static ?string $pluralModelLabel = 'Courses';

    /** Réservé au super admin (section 3 : éditions, courses et tarifs). */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole(Role::SuperAdmin->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Course')->columns(2)->columnSpanFull()->schema([
                Select::make('edition_id')->label('Édition')->options(fn () => Edition::all()->pluck('name', 'id'))->required(),
                TextInput::make('slug')->label('Identifiant (slug)')->required()->alphaDash(),
                ...Fields::translated('name', 'Nom'),
                TextInput::make('distance_m')->label('Distance (mètres)')->numeric()->required(),
                DateTimePicker::make('starts_at')->label('Départ')->required(),
                Toggle::make('is_kids')->label('Course enfants'),
                Toggle::make('requires_certificate')->label('Certificat médical obligatoire')->default(true),
                FileUpload::make('image_path')->label('Photo de la course (format paysage)')->image()->disk('public')
                    ->directory('races')->maxSize(3072)->imageEditor()->columnSpanFull(),
            ]),
            Section::make('Inscriptions')->columns(3)->columnSpanFull()->schema([
                TextInput::make('capacity')->label('Quota de places')->numeric()->required(),
                TextInput::make('min_age')->label('Âge minimum')->numeric()->default(0)->required(),
                TextInput::make('max_age')->label('Âge maximum')->numeric(),
                TextInput::make('bib_from')->label('Dossards : de')->numeric()->required(),
                TextInput::make('bib_to')->label('Dossards : à')->numeric()->required()->gte('bib_from'),
                DateTimePicker::make('registration_opens_at')->label('Ouverture des inscriptions')->required(),
                DateTimePicker::make('registration_closes_at')->label('Fermeture des inscriptions')->required()->after('registration_opens_at'),
                Fields::money('transfer_fee_cents', 'Frais de transfert')->default(0),
                DateTimePicker::make('transfer_deadline_at')->label('Date limite de transfert'),
            ]),
            Section::make('Prix par période')->columnSpanFull()->schema([
                Repeater::make('prices')->hiddenLabel()->relationship()->columns(4)->addActionLabel('Ajouter une période')->schema([
                    TextInput::make('label')->label('Période')->placeholder('Early bird, Normal, Tardif')->required(),
                    Fields::money('amount_cents', 'Prix')->required(),
                    DateTimePicker::make('starts_at')->label('Du')->required(),
                    DateTimePicker::make('ends_at')->label('Au')->required()->after('starts_at'),
                ]),
            ]),
            Section::make('Options payantes')->columnSpanFull()->collapsed()->schema([
                Repeater::make('options')->hiddenLabel()->defaultItems(0)->columns(4)->addActionLabel('Ajouter une option')->schema([
                    TextInput::make('key')->label('Clé')->required()->alphaDash(),
                    TextInput::make('name.fr')->label('Nom — Français')->required(),
                    TextInput::make('name.ar')->label('Nom — Arabe'),
                    Fields::money('price_cents', 'Prix')->required(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Course'),
                TextColumn::make('edition.year')->label('Édition'),
                TextColumn::make('starts_at')->label('Départ')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('places')->label('Inscrits / quota')
                    ->state(fn (Race $record) => ($record->capacity - $record->remainingPlaces()).' / '.$record->capacity),
                TextColumn::make('price')->label('Prix actuel')
                    ->state(fn (Race $record) => $record->currentPrice() ? Fields::formatMoney($record->currentPrice()->amount_cents) : '—'),
                TextColumn::make('bibs')->label('Dossards')->state(fn (Race $record) => $record->bib_from.' – '.$record->bib_to),
                IconColumn::make('is_kids')->label('Enfants')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRaces::route('/')];
    }
}
