<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\Fields;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'Utilisateurs';

    public const ROLE_LABELS = ['super_admin' => 'Super admin', 'admin' => 'Admin', 'volunteer' => 'Bénévole', 'runner' => 'Coureur / parent'];

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Seul le super admin gère les admins.
     *
     * @return array<string, string>
     */
    public static function assignableRoles(): array
    {
        return auth()->user()?->hasRole(Role::SuperAdmin->value)
            ? self::ROLE_LABELS
            : array_diff_key(self::ROLE_LABELS, ['super_admin' => 1, 'admin' => 1]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nom')->required(),
            TextInput::make('email')->label('Email')->disabled(),
            TextInput::make('phone')->label('Téléphone'),
            Select::make('locale')->label('Langue')->options(Fields::LOCALE_LABELS)->required(),
            Select::make('role_names')->label('Rôles')->multiple()->options(self::ROLE_LABELS)
                ->disableOptionWhen(fn (string $value) => ! array_key_exists($value, self::assignableRoles())),
            Toggle::make('is_active')->label('Compte actif'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nom')->searchable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('phone')->label('Téléphone')->searchable()->placeholder('—'),
                TextColumn::make('roles.name')->label('Rôles')->badge()->formatStateUsing(fn (string $state) => self::ROLE_LABELS[$state] ?? $state),
                TextColumn::make('locale')->label('Langue'),
                IconColumn::make('is_active')->label('Actif')->boolean(),
                TextColumn::make('chat_muted_until')->label('En sourdine jusqu\'au')->dateTime('d/m H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rôle')->options(self::ROLE_LABELS)
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', $data['value'])) : $query),
                Filter::make('muted')->label('En sourdine dans le chat')->query(fn (Builder $query) => $query->where('chat_muted_until', '>', now())),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (User $record) => auth()->user()->hasRole(Role::SuperAdmin->value) || ! $record->isAdmin())
                    ->mutateRecordDataUsing(fn (array $data, User $record) => $data + ['role_names' => $record->getRoleNames()->all()])
                    ->using(function (User $record, array $data) {
                        $before = $record->getRoleNames()->sort()->values()->all();
                        $allowed = array_keys(self::assignableRoles());
                        $kept = array_diff($before, $allowed);
                        $roles = array_values(array_unique([...$kept, ...array_intersect($data['role_names'] ?? [], $allowed)]));

                        $record->update(collect($data)->only(['name', 'phone', 'locale', 'is_active'])->all());
                        $record->syncRoles($roles);
                        if (! $record->is_active) {
                            $record->tokens()->delete();
                        }

                        sort($roles);
                        if ($before !== $roles) {
                            activity('roles')->causedBy(auth()->user())->performedOn($record)->event('roles')
                                ->withProperties(['before' => $before, 'after' => $roles])->log('Rôles modifiés');
                        }

                        return $record;
                    }),
                Action::make('unmute')->label('Lever la sourdine')->icon(Heroicon::OutlinedSpeakerWave)->color('gray')
                    ->visible(fn (User $record) => $record->isChatMuted())
                    ->action(function (User $record) {
                        $record->forceFill(['chat_muted_until' => null])->save();
                        Notification::make()->title('Sourdine levée')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
