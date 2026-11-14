<?php

namespace App\Filament\Resources\Checkins;

use App\Filament\Resources\Checkins\Pages\ManageCheckins;
use App\Models\Checkin;
use App\Models\VolunteerGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CheckinResource extends Resource
{
    protected static ?string $model = Checkin::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 5;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'pointage';

    protected static ?string $pluralModelLabel = 'Présences en direct';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('scanned_at', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('scanned_at')->label('Heure')->dateTime('d/m H:i:s')->sortable(),
                TextColumn::make('profile.user.name')->label('Bénévole')->searchable(),
                TextColumn::make('group.name')->label('Groupe'),
                TextColumn::make('type')->label('Pointage')->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'in' ? 'Arrivée' : 'Départ')
                    ->color(fn (string $state) => $state === 'in' ? 'success' : 'gray'),
                TextColumn::make('synced_at')->label('Reçu le')->dateTime('d/m H:i:s')
                    ->description(fn (Checkin $record) => $record->synced_at->diffInMinutes($record->scanned_at, true) > 2 ? 'Scan fait hors ligne' : null),
            ])
            ->filters([SelectFilter::make('group_id')->label('Groupe')->options(fn () => VolunteerGroup::pluck('name', 'id'))]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCheckins::route('/')];
    }
}
