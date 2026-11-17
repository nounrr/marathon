<?php

namespace App\Filament\Resources\Editions;

use App\Enums\Role;
use App\Filament\Resources\Editions\Pages\ManageEditions;
use App\Filament\Support\Fields;
use App\Models\Edition;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EditionResource extends Resource
{
    protected static ?string $model = Edition::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Événement';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'édition';

    protected static ?string $pluralModelLabel = 'Éditions';

    /** Réservé au super admin (section 3 : éditions, courses et tarifs). */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole(Role::SuperAdmin->value);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...Fields::translated('name', 'Nom'),
            TextInput::make('year')->label('Année')->numeric()->required(),
            TextInput::make('venue')->label('Lieu'),
            DatePicker::make('starts_on')->label('Début')->required(),
            DatePicker::make('ends_on')->label('Fin')->required()->afterOrEqual('starts_on'),
            TextInput::make('timezone')->label('Fuseau horaire')->default('Africa/Casablanca')->required(),
            FileUpload::make('image_path')->label('Photo d\'accueil (format paysage)')->image()->disk('public')
                ->directory('editions')->maxSize(3072)->imageEditor(),
            Toggle::make('is_current')->label('Édition en cours'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nom'),
                TextColumn::make('year')->label('Année')->sortable(),
                TextColumn::make('starts_on')->label('Début')->date('d/m/Y'),
                TextColumn::make('venue')->label('Lieu'),
                IconColumn::make('is_current')->label('En cours')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEditions::route('/')];
    }
}
