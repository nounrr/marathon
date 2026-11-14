<?php

namespace App\Filament\Resources\MessageReports;

use App\Filament\Resources\MessageReports\Pages\ManageMessageReports;
use App\Models\MessageReport;
use App\Services\ChatService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MessageReportResource extends Resource
{
    protected static ?string $model = MessageReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Chat';

    protected static ?int $navigationSort = 2;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'signalement';

    protected static ?string $pluralModelLabel = 'Messages signalés';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('message.user', 'message.channel', 'reporter');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = MessageReport::where('status', 'open')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('message.body')->label('Message')->wrap()->placeholder('(pièce jointe)'),
                TextColumn::make('message.user.name')->label('Auteur'),
                TextColumn::make('message.channel.name')->label('Salon'),
                TextColumn::make('reporter.name')->label('Signalé par'),
                TextColumn::make('reason')->label('Motif')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => ['open' => 'À traiter', 'resolved' => 'Message supprimé', 'dismissed' => 'Classé'][$state] ?? $state)
                    ->color(fn (string $state) => $state === 'open' ? 'danger' : 'gray'),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(['open' => 'À traiter', 'resolved' => 'Message supprimé', 'dismissed' => 'Classé'])->default('open')])
            ->recordActions([
                Action::make('deleteMessage')->label('Supprimer le message')->icon(Heroicon::OutlinedTrash)->color('danger')->requiresConfirmation()
                    ->visible(fn (MessageReport $record) => $record->status === 'open')
                    ->action(function (MessageReport $record) {
                        app(ChatService::class)->delete($record->message, auth()->user());
                        Notification::make()->title('Message supprimé')->success()->send();
                    }),
                Action::make('muteAuthor')->label('Mettre l\'auteur en sourdine')->icon(Heroicon::OutlinedNoSymbol)->color('warning')
                    ->visible(fn (MessageReport $record) => $record->status === 'open')
                    ->schema([TextInput::make('hours')->label('Durée (heures)')->numeric()->minValue(1)->default(24)->required()])
                    ->action(function (MessageReport $record, array $data) {
                        $record->message->user->forceFill(['chat_muted_until' => now()->addHours((int) $data['hours'])])->save();
                        activity('chat')->causedBy(auth()->user())->performedOn($record->message->user)->event('muted')
                            ->withProperties(['hours' => (int) $data['hours']])->log('Utilisateur mis en sourdine');
                        Notification::make()->title('Utilisateur mis en sourdine')->success()->send();
                    }),
                Action::make('dismiss')->label('Classer sans suite')->icon(Heroicon::OutlinedCheck)->color('gray')
                    ->visible(fn (MessageReport $record) => $record->status === 'open')
                    ->action(fn (MessageReport $record) => $record->update(['status' => 'dismissed'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessageReports::route('/')];
    }
}
