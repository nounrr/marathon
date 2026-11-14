<?php

namespace App\Filament\Widgets;

use App\Models\VolunteerGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class GroupCoverage extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Couverture des groupes de bénévoles';

    public function table(Table $table): Table
    {
        return $table
            ->query(VolunteerGroup::query()->with('shift'))
            ->poll('30s')
            ->paginated([10])
            ->emptyStateHeading('Aucun groupe')
            ->columns([
                TextColumn::make('name')->label('Groupe'),
                TextColumn::make('shift.name')->label('Créneau'),
                TextColumn::make('coverage')->label('Présents / requis')->badge()
                    ->state(fn (VolunteerGroup $record) => $record->coverage()['present'].' / '.$record->required_count)
                    ->color(fn (VolunteerGroup $record) => ['green' => 'success', 'orange' => 'warning', 'red' => 'danger'][$record->coverage()['level']]),
                TextColumn::make('assigned')->label('Affectés')->state(fn (VolunteerGroup $record) => $record->coverage()['assigned']),
            ]);
    }
}
