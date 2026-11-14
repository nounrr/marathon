<?php

namespace App\Filament\Resources\ChatChannels;

use App\Filament\Resources\ChatChannels\Pages\ManageChatChannels;
use App\Filament\Support\Fields;
use App\Models\ChatChannel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ChatChannelResource extends Resource
{
    protected static ?string $model = ChatChannel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Chat';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'salon';

    protected static ?string $pluralModelLabel = 'Salons';

    public const TYPE_LABELS = [
        'public' => 'Public', 'announcement' => 'Annonces (lecture seule)', 'race' => 'Course', 'parents' => 'Parents',
        'volunteers' => 'Bénévoles', 'group' => 'Groupe de bénévoles',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // Les autres types de salons sont créés automatiquement (course, parents, bénévoles, groupe).
            Select::make('type')->label('Type')->options(['public' => 'Public', 'announcement' => 'Annonces (lecture seule)'])
                ->required()->disabledOn('edit'),
            ...Fields::translated('name', 'Nom'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Salon'),
                TextColumn::make('type')->label('Type')->badge()->formatStateUsing(fn (string $state) => self::TYPE_LABELS[$state] ?? $state),
                TextColumn::make('messages_count')->label('Messages')->counts('messages'),
                IconColumn::make('is_archived')->label('Archivé')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (ChatChannel $record) => in_array($record->type, ['public', 'announcement'], true)),
                Action::make('archive')->label(fn (ChatChannel $record) => $record->is_archived ? 'Rouvrir' : 'Archiver (lecture seule)')
                    ->icon(Heroicon::OutlinedArchiveBox)->color('gray')->requiresConfirmation()
                    ->action(fn (ChatChannel $record) => $record->update(['is_archived' => ! $record->is_archived, 'archived_at' => $record->is_archived ? null : now()])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageChatChannels::route('/')];
    }
}
