<?php

namespace App\Filament\Resources\TrainingSessions\RelationManagers;

use App\Enums\RegistrationStatus;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Related Registrations';

    protected static bool $isLazy = false;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (auth()->user()?->can('sessions.view') ?? false)
            && (auth()->user()?->can('registrations.view') ?? false);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'company']))
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('reference')
                    ->label('Reference')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->fontFamily('mono')
                    ->weight('semibold'),
                TextColumn::make('registrant')
                    ->label('Registrant / Company')
                    ->getStateUsing(fn (Registration $record): string => $record->companyDisplayName()
                        ? $record->companyDisplayName()
                        : ($record->user?->name ?? 'Individual Participant'))
                    ->description(fn (Registration $record): ?string => $record->companyDisplayName() && $record->user?->name
                        ? 'Submitted by '.$record->user->name
                        : null)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $term = '%'.addcslashes(trim($search), '\\%_').'%';

                        return $query->where(function (Builder $q) use ($term): void {
                            $q->where('reference', 'like', $term)
                                ->orWhereHas('company', fn (Builder $c) => $c->where('name', 'like', $term))
                                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term));
                        });
                    })
                    ->wrap(),
                TextColumn::make('sponsorship')
                    ->label('Booking Type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'company' ? 'info' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'company' ? 'Company' : 'Individual'),
                TextColumn::make('seat_count')
                    ->label('Seats')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => $state.' '.($state === 1 ? 'seat' : 'seats')),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (mixed $state): string => match ($state instanceof BackedEnum ? $state->value : (string) $state) {
                        'confirmed', 'completed' => 'success',
                        'pending', 'awaiting_payment', 'awaiting_approval' => 'warning',
                        'cancelled', 'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (mixed $state): string => match ($state instanceof BackedEnum ? $state->value : (string) $state) {
                        'pending' => 'Pending Review',
                        'awaiting_approval' => 'Awaiting Approval',
                        'awaiting_payment' => 'Awaiting Payment',
                        'confirmed' => 'Confirmed',
                        'completed' => 'Completed',
                        'rejected' => 'Rejected',
                        'cancelled' => 'Cancelled',
                        default => ucfirst(str_replace('_', ' ', (string) $state)),
                    }),
                TextColumn::make('submitted_at')
                    ->label('Submitted (MYT)')
                    ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        RegistrationStatus::Pending->value => 'Pending Review',
                        RegistrationStatus::AwaitingApproval->value => 'Awaiting Approval',
                        RegistrationStatus::AwaitingPayment->value => 'Awaiting Payment',
                        RegistrationStatus::Confirmed->value => 'Confirmed',
                        RegistrationStatus::Completed->value => 'Completed',
                        RegistrationStatus::Rejected->value => 'Rejected',
                        RegistrationStatus::Cancelled->value => 'Cancelled',
                    ]),
                SelectFilter::make('sponsorship')
                    ->label('Booking Type')
                    ->options([
                        'company' => 'Company-sponsored',
                        'self' => 'Individual (Self-sponsored)',
                    ]),
            ])
            ->recordActions([
                Action::make('viewRegistration')
                    ->label('View Registration')
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Registration $record): bool => auth()->user()?->can('view', $record) ?? false)
                    ->url(fn (Registration $record): string => RegistrationResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('No registrations for this session yet')
            ->emptyStateDescription('Bookings submitted by individuals or corporate coordinators for this session will appear here.')
            ->defaultSort('submitted_at', 'desc');
    }
}
