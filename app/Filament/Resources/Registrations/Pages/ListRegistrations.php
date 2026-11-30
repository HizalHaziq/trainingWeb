<?php

namespace App\Filament\Resources\Registrations\Pages;

use App\Enums\RegistrationStatus;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Models\Registration;
use App\Support\SafeCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListRegistrations extends ListRecords
{
    protected static string $resource = RegistrationResource::class;

    /**
     * @var array<string, int>|null
     */
    private ?array $statusCountsCache = null;

    public function getSubheading(): ?string
    {
        return 'Review individual and company-sponsored training bookings. Select Review Registration on any row to inspect participants, company verification, seats, and payment status before making a decision.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export_csv')
                ->authorize(fn (): bool => auth()->user()?->can('reports.export') ?? false)
                ->label('Export Registrations CSV')
                ->color('gray')
                ->outlined()
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function (): StreamedResponse {
                    Gate::authorize('reports.export');

                    $exportIds = (clone $this->getFilteredTableQuery())
                        ->reorder('registrations.id')
                        ->pluck('registrations.id')
                        ->all();

                    return response()->streamDownload(function () use ($exportIds): void {
                        $handle = fopen('php://output', 'w');
                        SafeCsv::writeRow($handle, [
                            'Registration Reference',
                            'Booking Type',
                            'Applicant / Sponsoring Company',
                            'Training Programme',
                            'Session Date (MYT)',
                            'Participant Name',
                            'Participant Email',
                            'Phone',
                            'Position / Department',
                            'Status',
                            'Total Fee (MYR)',
                            'Submitted At (MYT)',
                        ]);

                        if ($exportIds !== []) {
                            Registration::query()
                                ->whereIn('id', $exportIds)
                                ->with([
                                    'session.training',
                                    'company',
                                    'registrationParticipants.participant',
                                ])
                                ->chunkById(200, function ($registrations) use ($handle): void {
                                    $tz = config('training.display_timezone');
                                    foreach ($registrations as $reg) {
                                        $sessionDate = $reg->session?->starts_at?->timezone($tz)->format('Y-m-d H:i') ?? 'N/A';
                                        $submittedAt = ($reg->submitted_at ?? $reg->created_at)?->timezone($tz)->format('Y-m-d H:i') ?? '';
                                        $applicantOrCompany = $reg->applicantSummaryName();

                                        foreach ($reg->registrationParticipants as $rp) {
                                            SafeCsv::writeRow($handle, [
                                                $reg->reference,
                                                $reg->sponsorshipLabel(),
                                                $applicantOrCompany,
                                                $reg->session?->training?->title ?? 'N/A',
                                                $sessionDate,
                                                $rp->participant?->full_name ?? 'N/A',
                                                $rp->participant?->email ?? 'N/A',
                                                $rp->participant?->phone ?? '',
                                                $rp->participant?->job_title ?? '',
                                                $reg->statusLabel(),
                                                number_format($reg->total_cents / 100, 2, '.', ''),
                                                $submittedAt,
                                            ]);
                                        }
                                    }
                                });
                        }

                        fclose($handle);
                    }, 'training-registrations-'.now()->format('Ymd-His').'.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
        ];
    }

    public function getTabs(): array
    {
        $counts = $this->statusCounts();
        $pendingCount = ($counts[RegistrationStatus::Pending->value] ?? 0)
            + ($counts[RegistrationStatus::AwaitingApproval->value] ?? 0);
        $awaitingPaymentCount = $counts[RegistrationStatus::AwaitingPayment->value] ?? 0;
        $confirmedCount = $counts[RegistrationStatus::Confirmed->value] ?? 0;
        $completedCount = $counts[RegistrationStatus::Completed->value] ?? 0;
        $cancelledRejectedCount = ($counts[RegistrationStatus::Cancelled->value] ?? 0)
            + ($counts[RegistrationStatus::Rejected->value] ?? 0);
        $allCount = array_sum($counts);

        return [
            'all' => Tab::make('All Registrations')
                ->badge($allCount),
            'pending_approval' => Tab::make('Pending Approval')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('registrations.status', [
                    RegistrationStatus::Pending,
                    RegistrationStatus::AwaitingApproval,
                ]))
                ->badge($pendingCount)
                ->badgeColor('warning'),
            'awaiting_payment' => Tab::make('Awaiting Payment')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('registrations.status', RegistrationStatus::AwaitingPayment))
                ->badge($awaitingPaymentCount)
                ->badgeColor('info'),
            'confirmed' => Tab::make('Confirmed')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('registrations.status', RegistrationStatus::Confirmed))
                ->badge($confirmedCount)
                ->badgeColor('success'),
            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('registrations.status', RegistrationStatus::Completed))
                ->badge($completedCount)
                ->badgeColor('success'),
            'cancelled_rejected' => Tab::make('Cancelled / Rejected')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('registrations.status', [
                    RegistrationStatus::Cancelled,
                    RegistrationStatus::Rejected,
                ]))
                ->badge($cancelledRejectedCount)
                ->badgeColor('gray'),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        if ($this->statusCountsCache !== null) {
            return $this->statusCountsCache;
        }

        $rows = Registration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [];
        foreach ($rows as $status => $count) {
            $counts[(string) $status] = (int) $count;
        }

        return $this->statusCountsCache = $counts;
    }
}
