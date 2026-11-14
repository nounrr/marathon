<?php

namespace App\Filament\Resources\Tasks;

use App\Events\TaskUpdated;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Http\Resources\TaskResource as TaskApiResource;
use App\Models\Task;
use App\Models\VolunteerGroup;
use App\Services\Notifier;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Bénévoles';

    protected static ?int $navigationSort = 4;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'tâche';

    protected static ?string $pluralModelLabel = 'Tâches';

    public const STATUS_LABELS = ['todo' => 'À faire', 'in_progress' => 'En cours', 'done' => 'Terminée'];

    public const PRIORITY_LABELS = ['low' => 'Basse', 'normal' => 'Normale', 'high' => 'Haute'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('group_id')->label('Groupe')->options(fn () => VolunteerGroup::pluck('name', 'id'))->required()->live(),
            TextInput::make('title')->label('Titre')->required()->maxLength(160),
            Textarea::make('description')->label('Description')->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Début'),
            DateTimePicker::make('ends_at')->label('Fin')->afterOrEqual('starts_at'),
            Select::make('priority')->label('Priorité')->options(self::PRIORITY_LABELS)->default('normal')->required(),
            Select::make('status')->label('Statut')->options(self::STATUS_LABELS)->default('todo')->required(),
            Select::make('assignees')->label('Assignée à')->multiple()->preload()
                ->relationship('assignees', 'id')
                ->getOptionLabelFromRecordUsing(fn ($record) => $record->user->name)
                ->helperText('Vide = tout le groupe.')->columnSpanFull(),
        ]);
    }

    /**
     * Toute création ou modification de tâche prévient les personnes concernées.
     */
    public static function announce(Task $task, string $action): void
    {
        $task->load('group', 'assignees.user');
        TaskUpdated::dispatch($task->group->ulid, ['task' => (new TaskApiResource($task))->resolve(), 'action' => $action]);
        app(Notifier::class)->push($task->concernedUserIds(), 'task_'.$action, ['title' => $task->title, 'group' => $task->group->name], ['task_id' => $task->ulid, 'group_id' => $task->group->ulid]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultGroup('status')
            ->columns([
                TextColumn::make('title')->label('Tâche')->searchable(),
                TextColumn::make('group.name')->label('Groupe'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUS_LABELS[$state])
                    ->color(fn (string $state) => ['todo' => 'gray', 'in_progress' => 'warning', 'done' => 'success'][$state]),
                TextColumn::make('priority')->label('Priorité')->badge()
                    ->formatStateUsing(fn (string $state) => self::PRIORITY_LABELS[$state])
                    ->color(fn (string $state) => $state === 'high' ? 'danger' : 'gray'),
                TextColumn::make('starts_at')->label('Début')->dateTime('d/m H:i'),
                TextColumn::make('assigned')->label('Assignée à')
                    ->state(fn (Task $record) => $record->assignees->isEmpty() ? 'Tout le groupe' : $record->assignees->map(fn ($profile) => $profile->user->name)->implode(', ')),
            ])
            ->filters([
                SelectFilter::make('group_id')->label('Groupe')->options(fn () => VolunteerGroup::pluck('name', 'id')),
                SelectFilter::make('status')->label('Statut')->options(self::STATUS_LABELS),
            ])
            ->recordActions([
                EditAction::make()->after(fn (Task $record) => self::announce($record, 'updated')),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTasks::route('/')];
    }
}
