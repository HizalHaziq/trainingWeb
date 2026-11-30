<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Enums\CompanyEmployeeStatus;
use App\Exceptions\BookingException;
use App\Models\CompanyEmployee;
use App\Services\CompanyEmployeeService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EmployeesRelationManager extends RelationManager
{
    protected static string $relationship = 'companyEmployees';

    protected static ?string $title = 'Company Employee Roster';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('participant.full_name')
                    ->label('Employee')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (CompanyEmployee $record): string => $record->displayEmail()),
                TextColumn::make('department')
                    ->label('Department')
                    ->placeholder('—'),
                TextColumn::make('job_title')
                    ->label('Job title')
                    ->formatStateUsing(fn (CompanyEmployee $record): string => $record->displayJobTitle() ?? '—'),
                TextColumn::make('status')
                    ->label('Employment status')
                    ->badge()
                    ->color(fn (CompanyEmployeeStatus $state): string => $state->color())
                    ->formatStateUsing(fn (CompanyEmployeeStatus $state): string => $state->label()),
                TextColumn::make('ended_at')
                    ->label('Removed on')
                    ->dateTime('d M Y')
                    ->placeholder('Active'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        CompanyEmployeeStatus::Active->value => 'Active Employees',
                        CompanyEmployeeStatus::Former->value => 'Former Employees',
                    ]),
            ])
            ->recordActions([
                Action::make('restore_employee')
                    ->label('Restore to Active')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('success')
                    ->visible(fn (CompanyEmployee $record): bool => $record->isFormer()
                        && (auth()->user()?->can('companies.manage') ?? false))
                    ->requiresConfirmation()
                    ->modalHeading('Restore Employee to Active Roster')
                    ->modalDescription('Reinstate this employee on the company\'s active employee roster? All historical training records and certificates remain intact.')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Reason for restoration')
                            ->required()
                            ->rows(2)
                            ->maxLength(500),
                    ])
                    ->action(function (CompanyEmployee $record, array $data): void {
                        try {
                            CompanyEmployeeService::restoreEmployee($record, auth()->user(), (string) $data['notes']);
                            Notification::make()->title('Employee restored to active roster')->success()->send();
                        } catch (BookingException $exception) {
                            Notification::make()->title('Could not restore employee')->body($exception->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->emptyStateHeading('No company roster employees yet')
            ->emptyStateDescription('Employees added through the Company Portal roster appear here.');
    }
}
