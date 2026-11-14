<?php

namespace App\Filament\Resources\VolunteerShifts;

use App\Filament\Resources\VolunteerShifts\Pages\ManageVolunteerShifts;
use App\Filament\Support\Fields;
use App\Models\Edition;
use App\Models\VolunteerShift;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VolunteerShiftResource extends Resource
{
    protected static ?string $model = VolunteerShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 2;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'créneau';

    protected static ?string $pluralModelLabel = 'Créneaux';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('edition_id')->label('Édition')->options(fn () => Edition::all()->pluck('name', 'id'))
                ->default(fn () => Edition::current()?->id)->required(),
            ...Fields::translated('name', 'Nom'),
            DateTimePicker::make('starts_at')->label('Début')->required(),
            DateTimePicker::make('ends_at')->label('Fin')->required()->after('starts_at'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('name')->label('Créneau'),
                TextColumn::make('starts_at')->label('Début')->dateTime('d/m/Y H:i'),
                TextColumn::make('ends_at')->label('Fin')->dateTime('d/m/Y H:i'),
                TextColumn::make('profiles_count')->label('Candidats')->counts('profiles'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageVolunteerShifts::route('/')];
    }
}
