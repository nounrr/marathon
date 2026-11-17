<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ManageOrders;
use App\Filament\Support\Fields;
use App\Models\Order;
use App\Services\PaymentService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\URL;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Inscriptions';

    protected static ?int $navigationSort = 2;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'paiement';

    protected static ?string $pluralModelLabel = 'Paiements';

    public const STATUS_LABELS = [
        'pending_payment' => 'En attente', 'paid' => 'Payé', 'expired' => 'Expiré', 'cancelled' => 'Annulé', 'refunded' => 'Remboursé',
    ];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user', 'payments', 'registrations.participant', 'registrations.race');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('ulid')->label('Numéro')->searchable()->limit(12)->copyable(),
                TextColumn::make('user.name')->label('Compte')->searchable(),
                TextColumn::make('kind')->label('Type')->formatStateUsing(fn (string $state) => $state === 'transfer' ? 'Transfert' : 'Inscription'),
                TextColumn::make('lines')->label('Inscriptions')->wrap()
                    ->state(fn (Order $record) => $record->registrations->map(fn ($r) => $r->participant->fullName().' — '.$r->race->name)->implode(', ')),
                TextColumn::make('total_cents')->label('Total')->formatStateUsing(fn ($state) => Fields::formatMoney($state))->sortable(),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => self::STATUS_LABELS[$state->value])
                    ->color(fn (OrderStatus $state) => match ($state) {
                        OrderStatus::Paid => 'success', OrderStatus::PendingPayment => 'warning', OrderStatus::Refunded => 'danger', default => 'gray',
                    }),
                TextColumn::make('gateway')->label('Moyen')
                    ->state(fn (Order $record) => $record->payments
                        ->first(fn ($payment) => in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true))
                        ?->gateway),
                TextColumn::make('paid_at')->label('Payé le')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('Statut')->options(self::STATUS_LABELS)])
            ->recordActions([
                Action::make('cash')->label('Paiement en espèces')->icon(Heroicon::OutlinedBanknotes)->color('success')
                    ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::PendingPayment, OrderStatus::Expired], true))
                    ->schema([TextInput::make('receipt')->label('Référence du reçu')->required()->maxLength(60)])
                    ->action(function (Order $record, array $data) {
                        app(PaymentService::class)->payCash($record, $data['receipt'], auth()->user());
                        Notification::make()->title('Paiement en espèces enregistré')->success()->send();
                    }),
                Action::make('refund')->label('Rembourser')->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')
                    ->visible(fn (Order $record) => $record->status === OrderStatus::Paid)
                    ->requiresConfirmation()
                    ->modalDescription('Les inscriptions de ce paiement seront annulées et les places libérées. Cette action est journalisée.')
                    ->schema([
                        Toggle::make('manual')->label('Le remboursement a déjà été fait (back-office CMI ou espèces)'),
                        Textarea::make('note')->label('Motif')->maxLength(255),
                    ])
                    ->action(function (Order $record, array $data) {
                        try {
                            app(PaymentService::class)->refund($record->payments->firstWhere('status', PaymentStatus::Paid), auth()->user(), (bool) $data['manual'], $data['note'] ?? null);
                            Notification::make()->title('Remboursement enregistré')->success()->send();
                        } catch (DomainException $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('receipt')->label('Reçu')->icon(Heroicon::OutlinedDocumentText)
                    ->visible(fn (Order $record) => filled($record->receipt_path))
                    ->url(fn (Order $record) => URL::temporarySignedRoute('files.receipt', now()->addMinutes(10), ['order' => $record->ulid]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOrders::route('/')];
    }
}
