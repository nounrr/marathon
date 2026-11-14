<?php

namespace App\Filament\Widgets;

use App\Models\HelpAlert;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestHelpAlerts extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Dernières alertes « Besoin d\'aide »';

    public function table(Table $table): Table
    {
        return $table
            ->query(HelpAlert::query()->with('profile.user', 'group')->latest('id'))
            ->poll('15s')
            ->paginated([5])
            ->emptyStateHeading('Aucune alerte')
            ->columns([
                TextColumn::make('created_at')->label('Heure')->dateTime('d/m H:i'),
                TextColumn::make('profile.user.name')->label('Bénévole'),
                TextColumn::make('group.name')->label('Groupe'),
                TextColumn::make('message')->label('Message')->wrap()->placeholder('—'),
                TextColumn::make('resolved_at')->label('État')->badge()
                    ->state(fn (HelpAlert $record) => $record->resolved_at ? 'Traitée' : 'En cours')
                    ->color(fn (HelpAlert $record) => $record->resolved_at ? 'success' : 'danger'),
            ]);
    }
}
