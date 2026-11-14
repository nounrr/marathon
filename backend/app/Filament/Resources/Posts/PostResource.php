<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\ManagePosts;
use App\Filament\Support\Fields;
use App\Models\Post;
use App\Models\Race;
use App\Models\VolunteerGroup;
use App\Services\PostService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Publications';

    protected static ?int $navigationSort = 1;

    /** Libellés en français : pas de majuscule à chaque mot. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'publication';

    protected static ?string $pluralModelLabel = 'Publications';

    public const TYPE_LABELS = ['news' => 'Actualité', 'alert' => 'Annonce urgente', 'sponsor' => 'Pub sponsor', 'reminder' => 'Rappel'];

    public const STATUS_LABELS = ['draft' => 'Brouillon', 'scheduled' => 'Programmée', 'published' => 'Publiée', 'archived' => 'Archivée'];

    public const TARGET_LABELS = [
        'all' => 'Tout le monde', 'race' => 'Inscrits d\'une course', 'parents' => 'Parents', 'volunteers' => 'Bénévoles',
        'group' => 'Un groupe de bénévoles', 'locale' => 'Une langue (filtre)', 'country' => 'Un pays (filtre)',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Type')->columns(3)->columnSpanFull()->schema([
                Select::make('type')->label('Type')->options(self::TYPE_LABELS)->required()->live(),
                TextInput::make('sponsor_name')->label('Nom du sponsor')->visible(fn (Get $get) => $get('type') === 'sponsor')
                    ->required(fn (Get $get) => $get('type') === 'sponsor'),
                Select::make('placement')->label('Emplacement')->options(['feed' => 'Carte dans le fil', 'banner' => 'Bannière en haut d\'un écran'])
                    ->default('feed')->visible(fn (Get $get) => $get('type') === 'sponsor')->live(),
                Select::make('banner_screen')->label('Écran de la bannière')
                    ->options(['home' => 'Accueil', 'races' => 'Courses', 'community' => 'Communauté', 'volunteer' => 'Bénévoles'])
                    ->visible(fn (Get $get) => $get('type') === 'sponsor' && $get('placement') === 'banner')
                    ->required(fn (Get $get) => $get('type') === 'sponsor' && $get('placement') === 'banner'),
            ]),
            Section::make('Contenu (un champ par langue, le français est affiché si une langue manque)')->columns(2)->columnSpanFull()->schema([
                ...Fields::translated('title', 'Titre'),
                ...Fields::translated('body', 'Texte', 'rich', false),
                FileUpload::make('image_path')->label('Image')->image()->disk('public')->directory('posts')->maxSize(2048),
                TextInput::make('video_url')->label('Vidéo YouTube (facultative)')->url(),
                TextInput::make('link')->label('Lien (URL ou écran de l\'app, ex. deuxmers://races)'),
                TextInput::make('promo_code')->label('Code promo affiché (facultatif)'),
            ]),
            Section::make('Public ciblé')->columnSpanFull()
                ->description('Les groupes de personnes s\'additionnent ; la langue et le pays filtrent le résultat. Sans ciblage : tout le monde.')
                ->schema([
                    Repeater::make('targets')->hiddenLabel()->relationship()->defaultItems(0)->columns(2)->addActionLabel('Ajouter un ciblage')->schema([
                        Select::make('target_type')->label('Cible')->options(self::TARGET_LABELS)->required()->live(),
                        Select::make('target_id')->label('Valeur')
                            ->options(fn (Get $get) => match ($get('target_type')) {
                                'race' => Race::all()->pluck('name', 'ulid'),
                                'group' => VolunteerGroup::pluck('name', 'ulid'),
                                'locale' => Fields::LOCALE_LABELS,
                                default => [],
                            })
                            ->visible(fn (Get $get) => in_array($get('target_type'), ['race', 'group', 'locale'], true))
                            ->required(fn (Get $get) => in_array($get('target_type'), ['race', 'group', 'locale'], true)),
                        TextInput::make('target_id')->label('Code pays (2 lettres, ex. MA)')->length(2)
                            ->visible(fn (Get $get) => $get('target_type') === 'country')
                            ->required(fn (Get $get) => $get('target_type') === 'country'),
                    ]),
                ]),
            Section::make('Programmation')->columns(3)->columnSpanFull()->schema([
                DateTimePicker::make('publish_at')->label('Date d\'envoi')->timezone('Africa/Casablanca')
                    ->helperText('Vide = dès que vous cliquez sur Publier. Heure de Casablanca.'),
                DateTimePicker::make('expires_at')->label('Date d\'expiration (facultative)')->timezone('Africa/Casablanca')->after('publish_at'),
                Toggle::make('send_push')->label('Envoyer une notification push')
                    ->helperText('Toujours envoyée pour une annonce urgente.')
                    ->visible(fn (Get $get) => $get('type') !== 'alert'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Titre')->limit(40)->searchable(),
                TextColumn::make('type')->label('Type')->badge()
                    ->formatStateUsing(fn (string $state) => self::TYPE_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => ['alert' => 'danger', 'sponsor' => 'warning'][$state] ?? 'info'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => ['published' => 'success', 'scheduled' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('publish_at')->label('Envoi')->dateTime('d/m/Y H:i', 'Africa/Casablanca')->placeholder('—'),
                TextColumn::make('recipients_count')->label('Destinataires'),
                TextColumn::make('delivered')->label('Livrées')->state(fn (Post $record) => $record->stats()['delivered']),
                TextColumn::make('viewed')->label('Vues')->state(fn (Post $record) => $record->stats()['viewed']),
                TextColumn::make('clicked')->label('Clics')->state(fn (Post $record) => $record->stats()['clicked']),
            ])
            ->filters([
                SelectFilter::make('type')->label('Type')->options(self::TYPE_LABELS),
                SelectFilter::make('status')->label('Statut')->options(self::STATUS_LABELS),
            ])
            ->recordActions([
                Action::make('publish')->icon(Heroicon::OutlinedPaperAirplane)->color('success')
                    ->label(fn (Post $record) => $record->publish_at?->isFuture() ? 'Programmer' : 'Publier')
                    ->visible(fn (Post $record) => in_array($record->status, ['draft', 'scheduled'], true))
                    ->requiresConfirmation()
                    ->modalHeading('Êtes-vous sûr ?')
                    ->modalDescription(fn (Post $record) => app(PostService::class)->recipientsCount($record).' destinataire(s) vont recevoir cette publication'
                        .($record->type === 'alert' ? ', avec une notification prioritaire qu\'ils ne peuvent pas désactiver.' : '.'))
                    ->action(function (Post $record) {
                        if ($record->publish_at?->isFuture()) {
                            $record->update(['status' => 'scheduled', 'recipients_count' => app(PostService::class)->recipientsCount($record)]);
                            Notification::make()->title('Publication programmée')->success()->send();

                            return;
                        }
                        app(PostService::class)->publish($record);
                        Notification::make()->title('Publication envoyée')->success()->send();
                    }),
                Action::make('archive')->label('Retirer')->icon(Heroicon::OutlinedArchiveBox)->color('gray')->requiresConfirmation()
                    ->visible(fn (Post $record) => $record->status === 'published')
                    ->action(fn (Post $record) => $record->update(['status' => 'archived'])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->headerActions([
                Action::make('export')->label('Exporter les statistiques (CSV)')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn () => route('admin.exports.posts')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePosts::route('/')];
    }
}
