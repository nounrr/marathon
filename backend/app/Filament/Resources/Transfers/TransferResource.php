<?php

namespace App\Filament\Resources\Transfers;

use App\Filament\Resources\Transfers\Pages\ManageTransfers;
use App\Filament\Support\Fields;
use App\Models\Transfer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TransferResource extends Resource
{
    protected static ?string $model = Transfer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Inscriptions';

    protected static ?int $navigationSort = 3;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'transfert';

    protected static ?string $pluralModelLabel = 'Transferts';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('registration.race.name')->label('Course'),
                TextColumn::make('fromUser.name')->label('De'),
                TextColumn::make('to_email')->label('Vers')->searchable(),
                TextColumn::make('fee_cents')->label('Frais')->formatStateUsing(fn ($state) => Fields::formatMoney($state)),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (string $state) => [
                    'pending' => 'Proposé', 'awaiting_payment' => 'En attente de paiement', 'completed' => 'Terminé', 'cancelled' => 'Annulé',
                ][$state] ?? $state),
                TextColumn::make('created_at')->label('Demandé le')->dateTime('d/m/Y H:i'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTransfers::route('/')];
    }
}
