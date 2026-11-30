<?php

namespace App\Filament\Resources\TrainingEvaluations;

use App\Filament\Resources\TrainingEvaluations\Pages\ListTrainingEvaluations;
use App\Filament\Resources\TrainingEvaluations\Pages\ViewTrainingEvaluation;
use App\Models\TrainingEvaluation;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TrainingEvaluationResource extends Resource
{
    protected static ?string $model = TrainingEvaluation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Finance';

    protected static ?string $navigationLabel = 'Training Feedback';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('certificates.view') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Evaluation Overview')->columns(2)->columnSpanFull()->schema([
                TextInput::make('session.training.title')
                    ->label('Course Title')
                    ->disabled(),

                TextInput::make('respondent_name')
                    ->label('Participant')
                    ->formatStateUsing(fn (TrainingEvaluation $record) => $record->is_anonymous ? 'Anonymous Participant' : ($record->registrationParticipant?->participant?->full_name ?? 'Participant'))
                    ->disabled(),

                TextInput::make('submitted_at')
                    ->label('Submission Time')
                    ->disabled(),
            ]),

            Section::make('Ratings Breakdown (1–5)')->columns(2)->columnSpanFull()->schema([
                TextInput::make('overall_rating')->label('Overall Score')->disabled(),
                TextInput::make('trainer_rating')->label('Trainer Quality')->disabled(),
                TextInput::make('content_rating')->label('Content Relevance')->disabled(),
                TextInput::make('materials_rating')->label('Materials & Labs')->disabled(),
                TextInput::make('facilities_rating')->label('Facilities & Platform')->disabled(),
                TextInput::make('organization_rating')->label('Organization')->disabled(),
                TextInput::make('usefulness_rating')->label('Career Value')->disabled(),
                TextInput::make('calculated_average')
                    ->label('Average Score')
                    ->formatStateUsing(fn (TrainingEvaluation $record) => $record->averageRating().' / 5.0')
                    ->disabled(),
            ]),

            Section::make('Written Qualitative Feedback')->columnSpanFull()->schema([
                Textarea::make('feedback_text')
                    ->label('What was most valuable?')
                    ->rows(3)
                    ->disabled(),

                Textarea::make('suggestions_text')
                    ->label('Suggestions for improvement')
                    ->rows(3)
                    ->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session.training.title')
                    ->label('Course Program')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('participant_name')
                    ->label('Participant')
                    ->state(fn (TrainingEvaluation $record) => $record->is_anonymous ? 'Anonymous' : ($record->registrationParticipant?->participant?->full_name ?? 'Participant'))
                    ->badge(fn (TrainingEvaluation $record) => $record->is_anonymous)
                    ->color(fn (TrainingEvaluation $record) => $record->is_anonymous ? 'gray' : 'primary'),

                TextColumn::make('overall_rating')
                    ->label('Overall')
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state >= 4 ? 'success' : ($state >= 3 ? 'warning' : 'danger')),

                TextColumn::make('trainer_rating')
                    ->label('Trainer')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('avg_rating')
                    ->label('Average')
                    ->state(fn (TrainingEvaluation $record) => $record->averageRating().' / 5')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('overall_rating', $direction)),

                TextColumn::make('feedback_text')
                    ->label('Key Feedback')
                    ->wrap()
                    ->placeholder('No comment provided'),

                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Pending')
                    ->sortable(),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->filters([
                Filter::make('submitted')
                    ->label('Only Submitted')
                    ->query(fn (Builder $query) => $query->whereNotNull('submitted_at'))
                    ->default(),

                SelectFilter::make('overall_rating')
                    ->options([
                        '5' => '5 Stars (Excellent)',
                        '4' => '4 Stars (Very Good)',
                        '3' => '3 Stars (Good)',
                        '2' => '2 Stars (Fair)',
                        '1' => '1 Star (Poor)',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingEvaluations::route('/'),
            'view' => ViewTrainingEvaluation::route('/{record}'),
        ];
    }
}
