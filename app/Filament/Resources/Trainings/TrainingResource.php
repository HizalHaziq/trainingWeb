<?php

namespace App\Filament\Resources\Trainings;

use App\Actions\DuplicateTraining;
use App\Enums\DeliveryType;
use App\Enums\TrainingStatus;
use App\Filament\Resources\Trainings\Pages\CreateTraining;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Filament\Resources\Trainings\Pages\ListTrainings;
use App\Filament\Resources\Trainings\RelationManagers\SessionsRelationManager;
use App\Models\Training;
use App\Support\Brochures;
use App\Support\Myr;
use App\Support\TrainingImages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

class TrainingResource extends Resource
{
    protected static ?string $model = Training::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $navigationLabel = 'Training Programmes';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'training programme';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basic Information')
                ->description('Enter the programme title, category, delivery format, and a short summary for the public catalogue. Session dates are scheduled after saving.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label('Programme title')
                        ->placeholder('e.g. defensive Driving & Fleet Safety Workshop')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                            if (blank($get('slug'))) {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        }),
                    TextInput::make('slug')
                        ->label('Web address slug')
                        ->helperText('Generated automatically from the title (lowercase letters, numbers and hyphens).')
                        ->required()
                        ->maxLength(255)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->unique(ignoreRecord: true),
                    Select::make('training_category_id')
                        ->label('Category')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('delivery_type')
                        ->label('Delivery format')
                        ->options(collect(DeliveryType::cases())->mapWithKeys(fn ($type) => [$type->value => ucfirst($type->value)])->all())
                        ->default('physical')
                        ->required(),
                    Textarea::make('short_description')
                        ->label('Short summary')
                        ->helperText('Shown on programme cards in the public catalogue (up to 500 characters).')
                        ->required()
                        ->maxLength(500)
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
            Section::make('Training Details & Entry Requirements')
                ->description('Provide the full course overview, learning outcomes, and who should attend.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    RichEditor::make('description')
                        ->label('Full description')
                        ->required()
                        ->fileAttachments(false)
                        ->toolbarButtons(['bold', 'italic', 'h2', 'h3', 'bulletList', 'orderedList', 'link', 'undo', 'redo'])
                        ->columnSpanFull(),
                    Textarea::make('objectives')->label('Course objectives (optional)')->rows(3)->maxLength(10000),
                    Textarea::make('learning_outcomes')->label('Learning outcomes (optional)')->rows(3)->maxLength(10000),
                    Textarea::make('target_participants')->label('Target participants (optional)')->rows(3)->maxLength(5000),
                    Textarea::make('prerequisites')->label('Entry requirements (optional)')->rows(3)->maxLength(5000),
                ]),
            Section::make('Schedule Capacity, Fees & Registration')
                ->description('Set the standard duration, default seat limit per session, and fee in Malaysian Ringgit (MYR).')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('duration_minutes')
                        ->label('Duration (minutes)')
                        ->helperText('Example: 480 minutes = 1 full training day (8 hours).')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(600000)
                        ->required(),
                    TextInput::make('default_capacity')
                        ->label('Default seats per session')
                        ->helperText('Used as the default seat limit when creating new sessions.')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(100000)
                        ->default(20)
                        ->required(),
                    Myr::input('fee_cents', 'Standard training fee (MYR)')->required(),
                    Myr::input('promotional_fee_cents', 'Promotional fee (optional)')->lte('fee_cents'),
                    Textarea::make('registration_instructions')
                        ->label('Participant registration instructions (optional)')
                        ->helperText('Shown on the registration form and confirmation page for this programme.')
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
            Section::make('Assessment and certificate requirements')->columns(2)->columnSpanFull()->schema([
                TextInput::make('certificate_validity_months')
                    ->label('Certificate Validity (Months)')
                    ->numeric()
                    ->placeholder('Leave empty for lifetime validity')
                    ->minValue(1)
                    ->suffix('Months'),
                Toggle::make('has_assessment')
                    ->label('Requires Knowledge Assessment / Exam')
                    ->live(),
                TextInput::make('passing_score')
                    ->label('Passing Score Required (%)')
                    ->numeric()
                    ->required(fn (Get $get): bool => (bool) $get('has_assessment'))
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%')
                    ->visible(fn (Get $get) => (bool) $get('has_assessment')),
                TextInput::make('certificate_heading')
                    ->label('Certificate Heading / Title')
                    ->placeholder('CERTIFICATE OF COMPLETION')
                    ->maxLength(255),
                TextInput::make('signatory_name')
                    ->label('Authorized Signatory Name')
                    ->placeholder('e.g. Mohd Hizal')
                    ->maxLength(255),
                TextInput::make('signatory_title')
                    ->label('Authorized Signatory Title')
                    ->placeholder('e.g. Director of Certification')
                    ->maxLength(255),
            ]),
            Section::make('Images, gallery and brochure')->columns(2)->columnSpanFull()->schema([
                TrainingImages::field('thumbnail_path', 'trainings/thumbnails')->label('Catalogue thumbnail'),
                TrainingImages::field('cover_path', 'trainings/covers')->label('Cover image'),
                Brochures::field()->columnSpanFull(),
                Repeater::make('images')->label('Programme gallery')->relationship()->orderColumn('sort_order')
                    ->schema([
                        TrainingImages::field('path', 'trainings/gallery')->label('Gallery image')->required(),
                        TextInput::make('alt_text')->label('Image description')->required()->maxLength(255),
                    ])->columns(2)->defaultItems(0)->maxItems(20)->reorderableWithButtons()
                    ->deleteAction(fn (Action $action): Action => $action->requiresConfirmation())
                    ->addActionLabel('Add gallery image')->columnSpanFull()
                    ->helperText('Up to 20 images. Use the move buttons to change the public display order. Save to apply replacements or removals.'),
            ]),
            Section::make('Publication')->description('Save as a draft until the course is ready to appear in the public catalogue.')->columns(2)->columnSpanFull()->schema([
                Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'])->default('draft')->required()
                    ->helperText('Published programmes in active categories appear in the public catalogue immediately.'),
                Toggle::make('is_featured')->label('Feature on homepage'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')
                ->label('Training programme')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->wrap()
                ->description(fn (Training $record): string => ucfirst($record->delivery_type->value).' · '.$record->durationLabel()),
            TextColumn::make('category.name')->label('Category')->sortable(),
            TextColumn::make('fee_cents')->label('Fee (MYR)')->formatStateUsing(fn (Training $record): string => $record->feeLabel()),
            TextColumn::make('status')
                ->badge()
                ->color(fn (TrainingStatus $state): string => match ($state) {
                    TrainingStatus::Published => 'success',
                    TrainingStatus::Draft => 'warning',
                    TrainingStatus::Archived => 'gray',
                })
                ->formatStateUsing(fn (TrainingStatus $state): string => ucfirst($state->value)),
            IconColumn::make('is_featured')->label('Featured')->boolean()->toggleable(),
            TextColumn::make('sessions_count')->counts('sessions')->label('Sessions'),
        ])->filters([
            SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived']),
            SelectFilter::make('training_category_id')->label('Category')->relationship('category', 'name'),
        ])->recordActions([
            EditAction::make()->label('Edit'),
            Action::make('publish')->label('Publish')->authorize('update')->color('success')->requiresConfirmation()
                ->modalHeading('Publish Training Programme')
                ->modalDescription('Publish this programme so it appears in the public training catalogue?')
                ->visible(fn (Training $record): bool => $record->status !== TrainingStatus::Published)
                ->action(fn (Training $record) => $record->update(['status' => TrainingStatus::Published])),
            Action::make('unpublish')->label('Move to Draft')->authorize('update')->color('warning')->requiresConfirmation()
                ->modalHeading('Move Programme to Draft')
                ->modalDescription('Hide this programme from the public catalogue while keeping existing sessions and registrations intact?')
                ->visible(fn (Training $record): bool => $record->status === TrainingStatus::Published)
                ->action(fn (Training $record) => $record->update(['status' => TrainingStatus::Draft])),
            ActionGroup::make([
                Action::make('preview')->label('Preview Public Page')->icon('heroicon-o-arrow-top-right-on-square')
                    ->authorize('update')->url(fn (Training $record): string => route('trainings.preview', $record))->openUrlInNewTab(),
                static::duplicateAction(),
                Action::make('archive')->label('Archive Programme')->authorize('update')->color('gray')->requiresConfirmation()
                    ->modalHeading('Archive Training Programme')
                    ->modalDescription('Archive this programme so it is hidden from active catalogue views?')
                    ->visible(fn (Training $record): bool => $record->status !== TrainingStatus::Archived)
                    ->action(fn (Training $record) => $record->update(['status' => TrainingStatus::Archived])),
            ])->label('More'),
        ])
            ->emptyStateHeading('No training programmes have been created yet')
            ->emptyStateDescription('Add a training programme first, then schedule session dates for participant registration.')
            ->defaultSort('created_at', 'desc');
    }

    public static function duplicateAction(): Action
    {
        return Action::make('duplicate')->label('Duplicate as draft')->icon('heroicon-o-document-duplicate')
            ->authorize('update')->requiresConfirmation()->modalDescription('Copy programme details and media into a new draft. Sessions and participant records are not copied.')
            ->action(function (Training $record, Action $action): void {
                try {
                    $copy = app(DuplicateTraining::class)->handle($record);
                } catch (Throwable $exception) {
                    report($exception);
                    Notification::make()->title('Programme could not be duplicated')->body('The source is unchanged. Please try again or ask an administrator to check storage.')->danger()->send();
                    $action->halt(shouldRollBackDatabaseTransaction: true);

                    return;
                }
                Notification::make()->title('Draft copy created')->success()->send();
                $action->redirect(static::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function getRelations(): array
    {
        return [SessionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListTrainings::route('/'), 'create' => CreateTraining::route('/create'), 'edit' => EditTraining::route('/{record}/edit')];
    }
}
