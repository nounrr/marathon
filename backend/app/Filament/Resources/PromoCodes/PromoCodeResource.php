<?php

namespace App\Filament\Resources\PromoCodes;

use App\Filament\Resources\PromoCodes\Pages\ManagePromoCodes;
use App\Models\PromoCode;
use App\Models\Race;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Événement';

    protected static ?int $navigationSort = 3;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'code promo';

    protected static ?string $pluralModelLabel = 'Codes promo';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Code')->required()->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn (string $state) => strtoupper(trim($state))),
            Select::make('type')->label('Type')->options(['percent' => 'Pourcentage (%)', 'fixed' => 'Montant fixe (centimes)'])->required(),
            TextInput::make('value')->label('Valeur')->numeric()->minValue(1)->required()
                ->helperText('Pourcentage (10 = 10 %) ou montant en centimes (5000 = 50 MAD).'),
            TextInput::make('max_uses')->label('Nombre d\'utilisations maximum')->numeric(),
            DateTimePicker::make('starts_at')->label('Début'),
            DateTimePicker::make('ends_at')->label('Fin')->after('starts_at'),
            Select::make('race_ids')->label('Limité aux courses')->multiple()
                ->options(fn () => Race::all()->pluck('name', 'id'))->helperText('Vide = toutes les courses.'),
            Toggle::make('is_active')->label('Actif')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->searchable(),
                TextColumn::make('type')->label('Type')->formatStateUsing(fn (string $state) => $state === 'percent' ? 'Pourcentage' : 'Montant fixe'),
                TextColumn::make('value')->label('Valeur'),
                TextColumn::make('used_count')->label('Utilisations')
                    ->formatStateUsing(fn ($state, PromoCode $record) => $state.' / '.($record->max_uses ?? '∞')),
                TextColumn::make('ends_at')->label('Fin')->dateTime('d/m/Y H:i'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePromoCodes::route('/')];
    }
}
