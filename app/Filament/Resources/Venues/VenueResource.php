<?php

namespace App\Filament\Resources\Venues;

use App\Filament\Resources\Venues\Pages\CreateVenue;
use App\Filament\Resources\Venues\Pages\EditVenue;
use App\Filament\Resources\Venues\Pages\ListVenues;
use App\Models\Venue;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Venue details')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(255),
                Select::make('type')->options(['physical' => 'Physical', 'online' => 'Online'])->default('physical')->required(),
                Textarea::make('address')->maxLength(2000)->columnSpanFull(),
                TextInput::make('city')->required()->maxLength(255)->helperText('For an online venue, enter Online.'),
                TextInput::make('state')->maxLength(255),
                TextInput::make('postal_code')->maxLength(20),
                TextInput::make('capacity')->integer()->minValue(1)->maxValue(100000),
                Toggle::make('is_active')->label('Active')->default(true)->helperText('Deactivation retains existing schedules.'),
            ]),
            Section::make('Private staff contact')->columns(2)->columnSpanFull()->schema([
                TextInput::make('contact_name')->maxLength(255),
                TextInput::make('contact_email')->email()->maxLength(255),
                TextInput::make('contact_phone')->tel()->maxLength(32),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->recordTitleAttribute('name')->columns([
            TextColumn::make('name')->searchable()->sortable()->wrap(),
            TextColumn::make('city')->searchable()->sortable(),
            TextColumn::make('state')->searchable(),
            TextColumn::make('type')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            TextColumn::make('sessions_count')->counts('sessions')->label('Schedules'),
            IconColumn::make('is_active')->boolean()->label('Active'),
        ])->filters([
            TernaryFilter::make('is_active')->label('Active status'),
            SelectFilter::make('type')->options(['physical' => 'Physical', 'online' => 'Online']),
        ])->recordActions([
            EditAction::make(),
            Action::make('deactivate')->authorize('update')->requiresConfirmation()->color('warning')
                ->modalDescription('Existing schedules keep this venue. Inactive venues cannot be selected for new assignments.')
                ->visible(fn (Venue $record): bool => $record->is_active)
                ->action(fn (Venue $record) => $record->update(['is_active' => false]))->successNotificationTitle('Venue deactivated'),
        ])->emptyStateHeading('No venues yet')->emptyStateDescription('Add a reusable venue for training sessions.')->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ListVenues::route('/'), 'create' => CreateVenue::route('/create'), 'edit' => EditVenue::route('/{record}/edit')];
    }
}
