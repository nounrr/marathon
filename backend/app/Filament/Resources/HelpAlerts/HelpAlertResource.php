<?php

namespace App\Filament\Resources\HelpAlerts;

use App\Filament\Resources\HelpAlerts\Pages\ManageHelpAlerts;
use App\Models\HelpAlert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class HelpAlertResource extends Resource
{
    protected static ?string $model = HelpAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 6;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'alerte';

    protected static ?string $pluralModelLabel = 'Alertes « Besoin d\'aide »';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = HelpAlert::whereNull('resolved_at')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('created_at')->label('Heure')->dateTime('d/m H:i'),
                TextColumn::make('profile.user.name')->label('Bénévole'),
                TextColumn::make('profile.user.phone')->label('Téléphone'),
                TextColumn::make('group.name')->label('Groupe'),
                TextColumn::make('message')->label('Message')->wrap(),
                TextColumn::make('position')->label('Position')->placeholder('Non partagée')
                    ->state(fn (HelpAlert $record) => $record->lat ? $record->lat.', '.$record->lng : null)
                    ->url(fn (HelpAlert $record) => $record->lat ? "https://www.google.com/maps?q={$record->lat},{$record->lng}" : null, true),
                TextColumn::make('resolved_at')->label('Traitée le')->dateTime('d/m H:i')->placeholder('En cours')->badge()
                    ->color(fn ($state) => $state ? 'success' : 'danger'),
            ])
            ->filters([TernaryFilter::make('resolved_at')->label('Traitée')->nullable()])
            ->recordActions([
                Action::make('resolve')->label('Marquer comme traitée')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (HelpAlert $record) => $record->resolved_at === null)
                    ->action(fn (HelpAlert $record) => $record->update(['resolved_at' => now(), 'resolved_by' => auth()->id()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageHelpAlerts::route('/')];
    }
}
