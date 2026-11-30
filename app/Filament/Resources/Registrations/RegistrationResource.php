<?php

namespace App\Filament\Resources\Registrations;

use App\Enums\CompanyVerificationStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Filament\Resources\Registrations\Pages\EditRegistration;
use App\Filament\Resources\Registrations\Pages\ListRegistrations;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Filament\Resources\Registrations\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Registrations\RelationManagers\StatusHistoriesRelationManager;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\Company;
use App\Models\Registration;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class RegistrationResource extends Resource
{
    protected static ?string $model = Registration::class;

    protected static ?string $slug = 'registrations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Registrations';

    protected static ?string $navigationLabel = 'Training Registrations';

    protected static ?string $modelLabel = 'training registration';

    protected static ?string $pluralModelLabel = 'Training Registrations';

    protected static ?string $recordTitleAttribute = 'reference';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->can('registrations.view') ?? false)) {
            return null;
        }

        $pending = Registration::whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval])->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registration details')->columns(2)->columnSpanFull()->schema([
                TextInput::make('reference')->label('Reference')->disabled(),
                TextInput::make('status')
                    ->label('Registration status')
                    ->formatStateUsing(fn (?Registration $record): string => $record?->statusLabel() ?? '—')
                    ->disabled(),
                TextInput::make('training_title')
                    ->label('Training programme')
                    ->formatStateUsing(fn (?Registration $record) => $record?->session?->training?->title)
                    ->disabled(),
                TextInput::make('session_schedule')
                    ->label('Schedule date')
                    ->formatStateUsing(fn (?Registration $record) => $record?->session?->displaySchedule() ?? '—')
                    ->disabled(),
                TextInput::make('seat_count')->label('Seats reserved')->disabled(),
                TextInput::make('total_fee')
                    ->label('Total fee')
                    ->formatStateUsing(fn (?Registration $record) => $record?->totalFeeLabel())
                    ->disabled(),
                TextInput::make('sponsorship')
                    ->label('Booking type')
                    ->formatStateUsing(fn (?Registration $record): string => $record?->sponsorshipLabel() ?? '—')
                    ->disabled(),
                TextInput::make('company_name')
                    ->label('Sponsoring company')
                    ->formatStateUsing(fn (?Registration $record) => $record?->companyDisplayName() ?? '—')
                    ->disabled(),
            ]),
            Section::make('Review & administrative notes')->columns(2)->columnSpanFull()->schema([
                Textarea::make('admin_notes')
                    ->label('Staff notes')
                    ->maxLength(2000)
                    ->columnSpanFull()
                    ->helperText('Internal staff notes for this registration.'),
                Textarea::make('rejection_reason')
                    ->label('Rejection reason')
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (?Registration $record) => ! empty($record?->rejection_reason)),
                Textarea::make('cancellation_reason')
                    ->label('Cancellation reason')
                    ->disabled()
                    ->columnSpanFull()
                    ->visible(fn (?Registration $record) => ! empty($record?->cancellation_reason)),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            // Section A — Registration Overview
            Section::make('Registration Overview')
                ->description('Booking reference, applicant sponsorship, and training session schedule in Malaysia Time (MYT).')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Callout::make('Financial or schedule resolution required')
                        ->warning()
                        ->columnSpanFull()
                        ->visible(fn (Registration $record): bool => $record->requiresResolution())
                        ->description(fn (Registration $record): string => $record->resolution_reason ?: 'This booking requires staff or Finance follow-up.'),
                    TextEntry::make('reference')
                        ->label('Registration Reference')
                        ->weight('bold')
                        ->copyable(),
                    TextEntry::make('booking_type_entry')
                        ->label('Booking Type')
                        ->badge()
                        ->state(fn (Registration $record): string => $record->sponsorshipLabel())
                        ->color(fn (Registration $record): string => $record->sponsorship === 'company' ? 'info' : 'gray'),
                    TextEntry::make('status_entry')
                        ->label('Current Status')
                        ->badge()
                        ->state(fn (Registration $record): string => $record->statusLabel())
                        ->color(fn (Registration $record): string => $record->statusColor()),
                    TextEntry::make('training_programme_entry')
                        ->label('Training Programme')
                        ->weight('bold')
                        ->columnSpan(2)
                        ->state(fn (Registration $record): string => $record->session?->training?->title ?? '—')
                        ->url(fn (Registration $record): ?string => $record->session && (auth()->user()?->can('view', $record->session) ?? false)
                            ? TrainingSessionResource::getUrl('view', ['record' => $record->training_session_id])
                            : null),
                    TextEntry::make('submitted_at_entry')
                        ->label('Submission Date (MYT)')
                        ->state(fn (Registration $record): string => ($record->submitted_at ?? $record->created_at)
                            ? ($record->submitted_at ?? $record->created_at)->timezone(config('training.display_timezone'))->format('d M Y, H:i').' MYT'
                            : '—'),
                    TextEntry::make('session_schedule_entry')
                        ->label('Session Date & Time (MYT)')
                        ->state(fn (Registration $record): string => $record->session
                            ? $record->session->displaySchedule().' ('.$record->session->durationLabel().')'
                            : 'Schedule TBA'),
                    TextEntry::make('session_location_entry')
                        ->label('Location')
                        ->state(function (Registration $record): string {
                            $session = $record->session;
                            if (! $session) {
                                return '—';
                            }

                            if (! $session->venue) {
                                return $session->locationLabel();
                            }

                            return collect([
                                $session->venue->name,
                                $session->venue->city,
                                $session->venue->state,
                            ])->filter()->implode(', ');
                        }),
                    TextEntry::make('participants_count_entry')
                        ->label('Number of Participants')
                        ->weight('semibold')
                        ->state(fn (Registration $record): string => $record->seat_count.' '.Str::plural('participant', $record->seat_count)),
                    TextEntry::make('rejection_reason')
                        ->label('Rejection Reason')
                        ->columnSpanFull()
                        ->visible(fn (Registration $record): bool => filled($record->rejection_reason)),
                    TextEntry::make('cancellation_reason')
                        ->label('Cancellation Reason')
                        ->columnSpanFull()
                        ->visible(fn (Registration $record): bool => filled($record->cancellation_reason)),
                    TextEntry::make('admin_notes')
                        ->label('Internal Staff Notes')
                        ->columnSpanFull()
                        ->visible(fn (Registration $record): bool => filled($record->admin_notes)),
                ]),

            // Section B — Participant Details
            Section::make('Participant Details')
                ->description('Registered participants and permitted contact information for this booking.')
                ->columnSpanFull()
                ->schema([
                    View::make('filament.registrations.participants-table')
                        ->viewData(fn (Registration $record): array => ['record' => $record]),
                ]),

            // Section C — Company Sponsorship
            Section::make('Company Sponsorship')
                ->description('Company verification confirms the organization. Registration approval confirms this specific training booking.')
                ->columns(3)
                ->columnSpanFull()
                ->visible(fn (Registration $record): bool => $record->sponsorship === 'company' || $record->company_id !== null)
                ->schema([
                    Callout::make('Company verification is separate from booking approval')
                        ->info()
                        ->columnSpanFull()
                        ->description('Company verification confirms the organization (organization-level). Registration approval confirms this specific training booking (booking-level). Approving a registration never verifies a company automatically.'),
                    Callout::make('Company verification is incomplete')
                        ->warning()
                        ->columnSpanFull()
                        ->visible(fn (Registration $record): bool => $record->company === null || ! $record->company->isVerified())
                        ->description(function (Registration $record): string {
                            if (! $record->company) {
                                return 'No verified company record is linked to this corporate booking. Review the organization in Companies before approving.';
                            }

                            $statusLabel = $record->company->resolvedVerificationStatus()->label();

                            return "Sponsoring organization \"{$record->companyDisplayName()}\" is currently {$statusLabel}. Complete organization verification in Companies before approving this training booking.";
                        }),
                    TextEntry::make('company_display_name')
                        ->label('Company Name')
                        ->weight('bold')
                        ->state(fn (Registration $record): string => $record->companyDisplayName() ?? '—'),
                    TextEntry::make('company_verification_state')
                        ->label('Company Verification Status')
                        ->badge()
                        ->state(fn (Registration $record): string => $record->company ? $record->company->resolvedVerificationStatus()->label() : 'Unlinked')
                        ->color(fn (Registration $record): string => $record->company ? $record->company->resolvedVerificationStatus()->color() : 'warning'),
                    TextEntry::make('company_sponsor_type')
                        ->label('Sponsor Type')
                        ->state(function (Registration $record): string {
                            $source = match ($record->company?->submission_source) {
                                'company_portal_registration' => 'Company Portal account',
                                'public_registration' => 'Public registration proposal',
                                'historical' => 'Historical directory record',
                                'staff' => 'MIROS staff directory',
                                default => null,
                            };

                            return $source ? "Company-sponsored ({$source})" : 'Company-sponsored';
                        }),
                    TextEntry::make('company_registration_no')
                        ->label('SSM / Registration Number')
                        ->state(fn (Registration $record): string => $record->companySnapshotAttribute('registration_number') ?? 'Not provided'),
                    TextEntry::make('company_contact_summary')
                        ->label('Organization Contact')
                        ->state(function (Registration $record): string {
                            $person = $record->companySnapshotAttribute('contact_person');
                            $phone = $record->companySnapshotAttribute('phone');

                            return collect([$person, $phone])->filter()->implode(' · ') ?: '—';
                        }),
                    TextEntry::make('company_billing_email_entry')
                        ->label('Billing Email')
                        ->visible(fn (): bool => auth()->user()?->can('payments.view') ?? false)
                        ->state(fn (Registration $record): string => $record->companySnapshotAttribute('billing_email') ?? '—'),
                    TextEntry::make('company_approval_summary')
                        ->label('Organization Review Details')
                        ->columnSpanFull()
                        ->state(function (Registration $record): string {
                            $company = $record->company;
                            if (! $company) {
                                return 'No organization record attached.';
                            }

                            if ($company->isVerified()) {
                                if ($company->verified_at) {
                                    $verifier = $company->verifiedByUser?->name ?? 'Authorized MIROS staff';

                                    return 'Verified on '.$company->verified_at->timezone(config('training.display_timezone'))->format('d M Y, H:i').' MYT by '.$verifier.'.';
                                }

                                return 'Verified organization in the MIROS company directory.';
                            }

                            if ($company->isRejected() && filled($company->rejection_reason)) {
                                return 'Organization rejected: '.$company->rejection_reason;
                            }

                            if ($company->needsCorrection() && filled($company->correction_notes)) {
                                return 'Corrections requested: '.$company->correction_notes;
                            }

                            if ($company->duplicate_review_flag) {
                                $matched = $company->duplicateOf ? " (#{$company->duplicateOf->id} {$company->duplicateOf->name})" : '';

                                return 'Flagged for possible duplicate organization review'.$matched.'. '.($company->duplicate_review_notes ?? '');
                            }

                            return 'Awaiting organization verification by authorized MIROS staff in Companies.';
                        }),
                    View::make('filament.registrations.company-verification-link')
                        ->columnSpanFull()
                        ->viewData(fn (Registration $record): array => ['record' => $record]),
                ]),

            // Section D — Booking and Seats
            Section::make('Booking and Seats')
                ->description('Accurate session capacity, confirmed occupancy, and active seat holds.')
                ->columns(5)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('booking_participants_metric')
                        ->label('Total Participants')
                        ->weight('bold')
                        ->state(fn (Registration $record): string => $record->seat_count.' '.Str::plural('seat', $record->seat_count)),
                    TextEntry::make('session_capacity_metric')
                        ->label('Session Capacity')
                        ->state(fn (Registration $record): string => $record->session ? $record->session->capacity.' seats' : '—'),
                    TextEntry::make('confirmed_occupancy_metric')
                        ->label('Confirmed Occupancy')
                        ->weight('semibold')
                        ->state(fn (Registration $record): string => $record->session ? $record->session->confirmedSeatsCount().' confirmed' : '—'),
                    TextEntry::make('pending_holds_metric')
                        ->label('Pending Seat Holds')
                        ->state(fn (Registration $record): string => $record->session ? $record->session->heldSeatsCount().' held' : '—'),
                    TextEntry::make('available_seats_metric')
                        ->label('Available Seats')
                        ->badge()
                        ->color(function (Registration $record): string {
                            $session = $record->session;
                            if (! $session) {
                                return 'gray';
                            }

                            $available = $session->availableSeats();
                            if ($available <= 0) {
                                return 'danger';
                            }

                            return $available <= max(2, (int) floor($session->capacity * 0.2)) ? 'warning' : 'success';
                        })
                        ->state(fn (Registration $record): string => $record->session?->seatsSummaryLabel() ?? '—'),
                    TextEntry::make('seat_reservation_note')
                        ->label('Booking Seat Hold Status')
                        ->columnSpanFull()
                        ->state(function (Registration $record): string {
                            $res = $record->seatReservation;
                            $tz = config('training.display_timezone');

                            if (! $res) {
                                return 'No active seat reservation record.';
                            }

                            return match ($res->status) {
                                ReservationStatus::Committed => 'Seats committed to this confirmed booking.',
                                ReservationStatus::Held => $record->reservation_expires_at
                                    ? 'Temporary seat hold active until '.$record->reservation_expires_at->timezone($tz)->format('d M Y, H:i').' MYT.'
                                    : 'Seats held pending administrative review.',
                                ReservationStatus::Released => 'Seat hold released'.($res->release_reason ? " ({$res->release_reason})" : '').'.',
                                ReservationStatus::Expired => 'Temporary seat hold expired.',
                            };
                        }),
                ]),

            // Section E — Payment Information
            Section::make('Payment Information')
                ->id('payment-information')
                ->description('Booking fee snapshot, current payment state, and confirmation requirements.')
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('fee_per_participant_entry')
                        ->label('Booking Fee (Per Seat)')
                        ->state(function (Registration $record): string {
                            $firstSeatFee = $record->registrationParticipants->first()?->fee_cents;
                            $perSeatCents = $firstSeatFee !== null
                                ? (int) $firstSeatFee
                                : ($record->seat_count > 0 ? intdiv($record->total_cents, $record->seat_count) : 0);

                            return 'RM '.number_format($perSeatCents / 100, 2);
                        }),
                    TextEntry::make('total_amount_entry')
                        ->label('Total Amount')
                        ->weight('bold')
                        ->state(fn (Registration $record): string => $record->totalFeeLabel()),
                    TextEntry::make('payment_status_entry')
                        ->label('Payment Status')
                        ->badge()
                        ->state(function (Registration $record): string {
                            if ($record->total_cents === 0) {
                                return 'No Payment Required';
                            }

                            $payment = $record->latestPayment;
                            if (! $payment) {
                                return 'Not Initiated';
                            }

                            return match ($payment->status) {
                                PaymentStatus::Succeeded => 'Paid',
                                PaymentStatus::Pending => 'Pending Payment',
                                PaymentStatus::Flagged => 'Flagged for Finance Review',
                                PaymentStatus::Failed => 'Payment Failed',
                                PaymentStatus::Cancelled => 'Cancelled',
                                PaymentStatus::Refunded => 'Refunded',
                                PaymentStatus::PartiallyRefunded => 'Partially Refunded',
                            };
                        })
                        ->color(function (Registration $record): string {
                            if ($record->total_cents === 0) {
                                return 'success';
                            }

                            $payment = $record->latestPayment;
                            if (! $payment) {
                                return 'gray';
                            }

                            return match ($payment->status) {
                                PaymentStatus::Succeeded => 'success',
                                PaymentStatus::Pending => 'warning',
                                PaymentStatus::Flagged => 'warning',
                                PaymentStatus::Failed, PaymentStatus::Cancelled => 'danger',
                                PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'info',
                            };
                        }),
                    TextEntry::make('payment_method_entry')
                        ->label('Payment Method')
                        ->state(function (Registration $record): string {
                            if ($record->total_cents === 0) {
                                return 'Complimentary (RM 0.00)';
                            }

                            $payment = $record->latestPayment;
                            if (! $payment) {
                                return '—';
                            }

                            $provider = match ($payment->provider) {
                                'stripe' => 'Stripe Online Checkout',
                                'billplz' => 'Billplz Online Banking',
                                'simulated' => 'Simulated (Non-production)',
                                'manual' => 'Manual / Bank Transfer',
                                default => ucfirst((string) $payment->provider),
                            };

                            return $payment->reference ? "{$provider} ({$payment->reference})" : $provider;
                        }),
                    TextEntry::make('payment_requirements_entry')
                        ->label('Payment Requirements Before Confirmation')
                        ->columnSpanFull()
                        ->state(function (Registration $record): string {
                            if ($record->total_cents === 0) {
                                return 'This session has no fee (RM 0.00). Approving this registration confirms the seats immediately.';
                            }

                            $settled = $record->payments->contains(fn ($p): bool => $p->status === PaymentStatus::Succeeded
                                && $p->currency === $record->currency
                                && (int) $p->paid_amount_cents === (int) $record->total_cents);

                            if ($settled && ! $record->requiresResolution()) {
                                return 'Verified payment matching the full booking total has been recorded.';
                            }

                            return 'Full payment of '.$record->totalFeeLabel().' is required before seats are confirmed. Approving a pending registration moves it to Awaiting Payment rather than bypassing payment settlement.';
                        }),
                ]),

            // Section F — Approval Actions
            Section::make('Approval Actions')
                ->description('Record an authorized booking decision or return to the Training Registrations queue.')
                ->columnSpanFull()
                ->schema([
                    View::make('filament.registrations.approval-actions')
                        ->viewData(fn (Registration $record): array => ['record' => $record]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'session.training',
                'session.venue',
                'company',
                'user',
                'registrationParticipants.participant',
            ]))
            ->recordTitleAttribute('reference')
            ->searchPlaceholder('Search reference, participant, company, or programme...')
            ->columns([
                TextColumn::make('applicant')
                    ->label('Applicant / Company')
                    ->weight('bold')
                    ->wrap()
                    ->state(fn (Registration $record): string => $record->applicantSummaryName())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $clean = trim($search);
                        $term = '%'.addcslashes($clean, '\\%_').'%';

                        return $query->where(function (Builder $q) use ($term): void {
                            $q->where('registrations.reference', 'like', $term)
                                ->orWhereHas('registrationParticipants.participant', fn (Builder $p) => $p->where('full_name', 'like', $term))
                                ->orWhereHas('company', fn (Builder $c) => $c->where('name', 'like', $term))
                                ->orWhereHas('session.training', fn (Builder $t) => $t->where('title', 'like', $term));

                            if (Registration::supportsCompanySnapshotSchema()) {
                                $q->orWhere('registrations.company_snapshot', 'like', $term);
                            }
                        });
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $dir = $direction === 'desc' ? 'DESC' : 'ASC';

                        return $query->orderByRaw(
                            'COALESCE((SELECT name FROM companies WHERE companies.id = registrations.company_id), (SELECT full_name FROM participants INNER JOIN registration_participants ON participants.id = registration_participants.participant_id WHERE registration_participants.registration_id = registrations.id ORDER BY registration_participants.id ASC LIMIT 1), "") '.$dir
                        );
                    })
                    ->description(function (Registration $record): HtmlString {
                        $lines = [];
                        $lines[] = '<span>'.e($record->sponsorshipLabel()).' · <span class="break-all">'.e($record->reference).'</span></span>';

                        if ($record->sponsorship === 'company' && $record->company && ! $record->company->isVerified()) {
                            $lines[] = '<span class="block font-semibold text-amber-800 dark:text-amber-300">'
                                .'Company: '.e($record->company->resolvedVerificationStatus()->label())
                                .'</span>';
                        }

                        if ($record->session) {
                            $lines[] = '<span class="block sm:hidden font-medium text-[var(--color-ink)]">'
                                .e($record->session->training?->title ?? 'Training session')
                                .'</span>';
                            $lines[] = '<span class="block sm:hidden">'
                                .e($record->session->displayDate()).' · '
                                .e($record->seat_count.' '.Str::plural('participant', $record->seat_count)).' · '
                                .e($record->statusLabel())
                                .'</span>';
                        }

                        return new HtmlString(implode('', $lines));
                    }),

                TextColumn::make('session.training.title')
                    ->label('Training Programme')
                    ->weight('semibold')
                    ->wrap()
                    ->sortable()
                    ->visibleFrom('sm')
                    ->description(function (Registration $record): ?HtmlString {
                        $session = $record->session;
                        if (! $session) {
                            return null;
                        }

                        $parts = [];
                        $parts[] = '<span class="block xl:hidden">'
                            .e($session->displayDate()).' · '.e($session->displayTime())
                            .'</span>';
                        $parts[] = '<span class="block xl:hidden">'
                            .e($record->seat_count.' '.Str::plural('participant', $record->seat_count)).' · '.e($record->totalFeeLabel())
                            .'</span>';
                        $parts[] = '<span class="hidden xl:inline">'
                            .e($session->locationLabel())
                            .'</span>';

                        return new HtmlString(implode('', $parts));
                    }),

                TextColumn::make('session.starts_at')
                    ->label('Session Date')
                    ->state(fn (Registration $record): string => $record->session?->displayDate() ?? 'Schedule TBA')
                    ->description(fn (Registration $record): ?string => $record->session
                        ? $record->session->displayTime().' · '.$record->session->durationLabel()
                        : null)
                    ->sortable()
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->visibleFrom('xl'),

                TextColumn::make('seat_count')
                    ->label('Participants')
                    ->state(fn (Registration $record): string => $record->seat_count.' '.Str::plural('participant', $record->seat_count))
                    ->description(fn (Registration $record): string => $record->totalFeeLabel())
                    ->sortable()
                    ->wrap(false)
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->visibleFrom('xl'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->extraCellAttributes(['class' => 'fi-schedule-nowrap'])
                    ->color(fn (Registration $record): string => $record->statusColor())
                    ->formatStateUsing(fn (mixed $state, Registration $record): string => $record->statusLabel())
                    ->visibleFrom('sm'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Registration Status')
                    ->options([
                        RegistrationStatus::Pending->value => 'Pending Review',
                        RegistrationStatus::AwaitingApproval->value => 'Awaiting Approval',
                        RegistrationStatus::AwaitingPayment->value => 'Awaiting Payment',
                        RegistrationStatus::Confirmed->value => 'Confirmed',
                        RegistrationStatus::Completed->value => 'Completed',
                        RegistrationStatus::Cancelled->value => 'Cancelled',
                        RegistrationStatus::Rejected->value => 'Rejected',
                    ]),
                SelectFilter::make('sponsorship')
                    ->label('Booking Type')
                    ->options([
                        'self' => 'Individual',
                        'company' => 'Company-sponsored',
                    ]),
                SelectFilter::make('training')
                    ->relationship('session.training', 'title')
                    ->label('Training Programme')
                    ->searchable()
                    ->preload(),
                Filter::make('session_date')
                    ->label('Session Date')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('from_date')
                            ->label('From date (MYT)'),
                        DatePicker::make('until_date')
                            ->label('Until date (MYT)'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $tz = config('training.display_timezone');

                        if (filled($data['from_date'] ?? null)) {
                            $fromUtc = CarbonImmutable::parse((string) $data['from_date'], $tz)->startOfDay()->utc();
                            $query->whereHas('session', fn (Builder $s) => $s->where('training_sessions.starts_at', '>=', $fromUtc));
                        }

                        if (filled($data['until_date'] ?? null)) {
                            $untilUtc = CarbonImmutable::parse((string) $data['until_date'], $tz)->endOfDay()->utc();
                            $query->whereHas('session', fn (Builder $s) => $s->where('training_sessions.starts_at', '<=', $untilUtc));
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['from_date'] ?? null)) {
                            $indicators[] = Indicator::make('Session from: '.CarbonImmutable::parse((string) $data['from_date'])->format('d M Y'))
                                ->removeField('from_date');
                        }

                        if (filled($data['until_date'] ?? null)) {
                            $indicators[] = Indicator::make('Session until: '.CarbonImmutable::parse((string) $data['until_date'])->format('d M Y'))
                                ->removeField('until_date');
                        }

                        return $indicators;
                    }),
                SelectFilter::make('company_verification')
                    ->label('Company Verification State')
                    ->visible(fn (): bool => Company::supportsExtendedVerificationSchema())
                    ->options([
                        CompanyVerificationStatus::Verified->value => 'Verified organization',
                        CompanyVerificationStatus::PendingVerification->value => 'Pending verification',
                        CompanyVerificationStatus::NeedsCorrection->value => 'Needs correction',
                        CompanyVerificationStatus::Rejected->value => 'Rejected organization',
                        CompanyVerificationStatus::Inactive->value => 'Inactive organization',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if (blank($value)) {
                            return $query;
                        }

                        return $query->where('registrations.sponsorship', 'company')
                            ->whereHas('company', fn (Builder $c) => $c->where('companies.verification_status', $value));
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Review Registration')
                    ->button()
                    ->color('gray')
                    ->outlined()
                    ->size('sm')
                    ->icon(null),
            ])
            ->emptyStateHeading('No training registrations match this view')
            ->emptyStateDescription('When individual applicants or corporate coordinators submit a training booking, it appears here. Switch tabs or clear filters to view other bookings.')
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            PaymentsRelationManager::class,
            StatusHistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrations::route('/'),
            'view' => ViewRegistration::route('/{record}'),
            'edit' => EditRegistration::route('/{record}/edit'),
        ];
    }
}
