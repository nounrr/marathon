<?php

namespace App\Filament\Resources\BannedWords;

use App\Filament\Resources\BannedWords\Pages\ManageBannedWords;
use App\Filament\Support\Fields;
use App\Models\BannedWord;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BannedWordResource extends Resource
{
    protected static ?string $model = BannedWord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static string|UnitEnum|null $navigationGroup = 'Chat';

    protected static ?int $navigationSort = 3;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'mot interdit';

    protected static ?string $pluralModelLabel = 'Mots interdits';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('word')->label('Mot ou expression')->required()->maxLength(80),
            Select::make('locale')->label('Langue')->options(Fields::LOCALE_LABELS)->placeholder('Toutes'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('word')->label('Mot')->searchable(),
                TextColumn::make('locale')->label('Langue')->placeholder('Toutes')
                    ->formatStateUsing(fn (?string $state) => Fields::LOCALE_LABELS[$state] ?? $state),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBannedWords::route('/')];
    }
}
