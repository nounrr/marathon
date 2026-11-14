<?php

namespace App\Filament\Resources\WaitlistEntries;

use App\Filament\Resources\WaitlistEntries\Pages\ManageWaitlistEntries;
use App\Models\Race;
use App\Models\WaitlistEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class WaitlistEntryResource extends Resource
{
    protected static ?string $model = WaitlistEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Événement';

    protected static ?int $navigationSort = 4;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'entrée de liste d\'attente';

    protected static ?string $pluralModelLabel = 'Liste d\'attente';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                TextColumn::make('race.name')->label('Course'),
                TextColumn::make('position')->label('Rang')->sortable(),
                TextColumn::make('participant')->label('Participant')->state(fn (WaitlistEntry $record) => $record->participant->fullName()),
                TextColumn::make('user.email')->label('Compte'),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (string $state) => [
                    'waiting' => 'En attente', 'notified' => 'Place proposée', 'converted' => 'Inscrit', 'expired' => 'Expirée', 'cancelled' => 'Annulée',
                ][$state] ?? $state),
                TextColumn::make('expires_at')->label('Place réservée jusqu\'au')->dateTime('d/m/Y H:i'),
            ])
            ->filters([SelectFilter::make('race_id')->label('Course')->options(fn () => Race::all()->pluck('name', 'id'))]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWaitlistEntries::route('/')];
    }
}
