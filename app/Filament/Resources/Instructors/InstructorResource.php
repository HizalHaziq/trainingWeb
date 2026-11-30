<?php

namespace App\Filament\Resources\Instructors;

use App\Filament\Resources\Instructors\Pages\CreateInstructor;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Instructors\Pages\ListInstructors;
use App\Filament\Resources\Instructors\RelationManagers\SessionsRelationManager;
use App\Models\Instructor;
use App\Support\TrainingImages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Public instructor profile')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Full name')->required()->maxLength(255),
                TextInput::make('professional_title')->maxLength(255),
                TextInput::make('specialization')->maxLength(255),
                Toggle::make('is_active')->label('Active')->default(true)->helperText('Inactive profiles are hidden publicly. Existing schedule assignments are retained.'),
                Textarea::make('biography')->maxLength(10000)->rows(5)->columnSpanFull(),
                TrainingImages::field('photo_path', 'instructors/photos')->label('Profile image')->columnSpanFull(),
            ]),
            Section::make('Private staff contact')->description('Visible only to staff authorized to manage instructors. Never included in public profiles.')->columns(2)->columnSpanFull()->schema([
                TextInput::make('email')->email()->maxLength(255),
                TextInput::make('phone')->tel()->maxLength(32),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->recordTitleAttribute('name')->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('professional_title')->searchable()->wrap(),
            TextColumn::make('specialization')->searchable()->wrap(),
            TextColumn::make('sessions_count')->counts('sessions')->label('Schedules'),
            IconColumn::make('is_active')->boolean()->label('Active'),
        ])->filters([TernaryFilter::make('is_active')->label('Active status')])->recordActions([
            EditAction::make(),
            Action::make('deactivate')->authorize('update')->requiresConfirmation()->color('warning')
                ->modalDescription('Hide the public profile and prevent new assignments. Existing schedules retain their instructor.')
                ->visible(fn (Instructor $record): bool => $record->is_active)
                ->action(fn (Instructor $record) => $record->update(['is_active' => false]))->successNotificationTitle('Instructor deactivated'),
        ])->emptyStateHeading('No instructors yet')->emptyStateDescription('Add an instructor, then assign them to programme sessions.')->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [SessionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListInstructors::route('/'), 'create' => CreateInstructor::route('/create'), 'edit' => EditInstructor::route('/{record}/edit')];
    }
}
