<?php

namespace App\Filament\Resources\Activities;

use App\Filament\Resources\Activities\Pages\ManageActivities;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Journal d'activité : qui a fait quoi et quand (paiements, remboursements, rôles, suppressions).
 */
class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'activité';

    protected static ?string $pluralModelLabel = 'Journal d\'activité';

    public const LOG_LABELS = ['payments' => 'Paiements', 'roles' => 'Rôles', 'chat' => 'Chat', 'deletions' => 'Suppressions'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('causer.name')->label('Par')->placeholder('Système'),
                TextColumn::make('log_name')->label('Domaine')->badge()->formatStateUsing(fn (?string $state) => self::LOG_LABELS[$state] ?? $state),
                TextColumn::make('description')->label('Action')->searchable(),
                TextColumn::make('properties')->label('Détails')->wrap()
                    ->formatStateUsing(fn (?Collection $state) => ($state ?? collect())->map(fn ($value, $key) => $key.' : '.(is_scalar($value) || $value === null ? var_export($value, true) : json_encode($value, JSON_UNESCAPED_UNICODE)))->implode(' · ')),
            ])
            ->filters([SelectFilter::make('log_name')->label('Domaine')->options(self::LOG_LABELS)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivities::route('/')];
    }
}
