<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentRegistrations extends TableWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('registrations.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table->heading('Recent registrations')
            ->description('Latest individual and corporate training bookings.')
            ->query(Registration::query()->with(['session.training', 'user', 'company'])->latest('submitted_at'))
            ->columns([
                TextColumn::make('applicant')
                    ->label('Participant / Company')
                    ->getStateUsing(fn (Registration $record): string => $record->companyDisplayName() ?: ($record->user?->name ?? 'Applicant'))
                    ->weight('bold')
                    ->description(fn (Registration $record): string => $record->reference),
                TextColumn::make('session.training.title')->label('Training programme')->wrap(),
                TextColumn::make('seat_count')->label('Participants'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (RegistrationStatus $state): string => match ($state) {
                        RegistrationStatus::Confirmed, RegistrationStatus::Completed => 'success',
                        RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval, RegistrationStatus::AwaitingPayment => 'warning',
                        RegistrationStatus::Rejected, RegistrationStatus::Cancelled => 'danger',
                    })
                    ->formatStateUsing(fn (RegistrationStatus $state) => str($state->value)->replace('_', ' ')->title()),
                TextColumn::make('submitted_at')->label('Submitted (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone')),
            ])
            ->recordActions([
                Action::make('view_registration')
                    ->label('Review')
                    ->url(fn (Registration $record): string => RegistrationResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([5, 10, 25])->defaultPaginationPageOption(5)
            ->emptyStateHeading('No registrations submitted yet')
            ->emptyStateDescription('New participant and company registrations will appear here automatically.');
    }
}
