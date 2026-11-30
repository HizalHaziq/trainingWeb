<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingCompletionStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\SafeCsv;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /** @return array<string, array{label: string, permission: string}> */
    public static function definitions(): array
    {
        return [
            'registrations' => ['label' => 'Registration summary', 'permission' => 'registrations.view'],
            'popularity' => ['label' => 'Programme popularity', 'permission' => 'payments.view'],
            'session_counts' => ['label' => 'Registration by session', 'permission' => 'registrations.view'],
            'company_sponsorship' => ['label' => 'Company sponsorships', 'permission' => 'companies.view'],
            'cancellations_rejections' => ['label' => 'Cancellations & rejections', 'permission' => 'registrations.view'],
            'capacity' => ['label' => 'Capacity utilization', 'permission' => 'trainings.view'],
            'pending_payments' => ['label' => 'Pending payments', 'permission' => 'payments.view'],
            'completions' => ['label' => 'Completion summary', 'permission' => 'certificates.view'],
        ];
    }

    /**
     * 1. Registration summary by date range.
     *
     * @return array{records: Collection, total_registrations: int, total_seats: int, total_cents: int}
     */
    public static function getRegistrationSummary(?string $startDate = null, ?string $endDate = null): array
    {
        $query = Registration::with(['session.training', 'company', 'user'])
            ->orderByRaw('COALESCE(submitted_at, created_at) DESC');

        if ($startDate) {
            $query->whereRaw('COALESCE(submitted_at, created_at) >= ?', [Carbon::parse($startDate, config('training.display_timezone'))->startOfDay()->utc()]);
        }
        if ($endDate) {
            $query->whereRaw('COALESCE(submitted_at, created_at) < ?', [Carbon::parse($endDate, config('training.display_timezone'))->startOfDay()->addDay()->utc()]);
        }

        $records = $query->get();

        return [
            'records' => $records,
            'total_registrations' => $records->count(),
            'total_seats' => $records->sum('seat_count'),
            'total_cents' => $records->sum('total_cents'),
        ];
    }

    /**
     * 2. Training programme popularity.
     */
    public static function getProgrammePopularity(): Collection
    {
        return Training::query()
            ->withCount(['sessions'])
            ->with(['category', 'sessions.registrations'])
            ->get()
            ->map(function (Training $training) {
                $registrations = $training->sessions->flatMap(fn (TrainingSession $session) => $session->registrations);
                $confirmedSeats = $registrations->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])->sum('seat_count');
                $totalRevenueCents = $registrations->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])->sum('total_cents');

                return (object) [
                    'id' => $training->id,
                    'title' => $training->title,
                    'category' => $training->category?->name ?? 'Uncategorized',
                    'session_count' => $training->sessions_count,
                    'total_registrations' => $registrations->count(),
                    'confirmed_seats' => $confirmedSeats,
                    'total_revenue_cents' => $totalRevenueCents,
                ];
            })
            ->sortByDesc('confirmed_seats')
            ->values();
    }

    /**
     * 3. Registration count by session.
     */
    public static function getSessionRegistrationCounts(): Collection
    {
        return TrainingSession::with(['training', 'venue', 'registrations'])->withReservedSeats()
            ->latest('starts_at')
            ->get()
            ->map(function (TrainingSession $session) {
                $registrations = $session->registrations;
                $confirmed = $registrations->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])->sum('seat_count');
                $pending = max(0, (int) $session->reserved_seats - $confirmed);

                return (object) [
                    'session_id' => $session->id,
                    'training_title' => $session->training->title,
                    'starts_at' => $session->starts_at,
                    'venue' => $session->venue?->name ?? 'Online',
                    'capacity' => $session->capacity,
                    'available_seats' => $session->availableSeats(),
                    'confirmed_seats' => $confirmed,
                    'pending_seats' => $pending,
                    'status' => $session->status->value,
                ];
            });
    }

    /**
     * 4. Company-sponsored registrations report.
     */
    public static function getCompanySponsorshipReport(?User $user = null): Collection
    {
        $canViewBilling = ($user ?? auth()->user())?->can('payments.view') ?? false;

        return Company::with('registrations')
            ->get()
            ->map(function (Company $company) use ($canViewBilling) {
                $regs = $company->registrations;
                $confirmedRegs = $regs->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
                $pendingRegs = $regs->whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval]);

                return (object) [
                    'company_name' => $company->name,
                    'reg_no' => $company->registration_number ?? '—',
                    'contact_person' => $company->contact_person ?? '—',
                    'email' => $canViewBilling ? ($company->billing_email ?? '—') : '—',
                    'total_registrations' => $regs->count(),
                    'confirmed_registrations' => $confirmedRegs->count(),
                    'pending_approvals' => $pendingRegs->count(),
                    'total_sponsored_seats' => $regs->sum('seat_count'),
                    'total_billed_cents' => $regs->sum('total_cents'),
                ];
            })
            ->sortByDesc('total_sponsored_seats')
            ->values();
    }

    /**
     * 6. Cancellation and rejection counts.
     *
     * @return array{cancelled_count: int, rejected_count: int, records: Collection}
     */
    public static function getCancellationsAndRejectionsReport(): array
    {
        $records = Registration::with(['session.training', 'user'])
            ->whereIn('status', [RegistrationStatus::Cancelled, RegistrationStatus::Rejected])
            ->latest('updated_at')
            ->get();

        return [
            'cancelled_count' => $records->where('status', RegistrationStatus::Cancelled)->count(),
            'rejected_count' => $records->where('status', RegistrationStatus::Rejected)->count(),
            'records' => $records,
        ];
    }

    /**
     * 7. Training capacity utilization report.
     */
    public static function getCapacityUtilizationReport(): Collection
    {
        return TrainingSession::with(['training', 'venue'])
            ->withReservedSeats()
            ->whereIn('status', [SessionStatus::Scheduled, SessionStatus::Open, SessionStatus::Closed, SessionStatus::Completed])
            ->latest('starts_at')
            ->get()
            ->map(function (TrainingSession $session) {
                $reserved = (int) $session->reserved_seats;

                $capacity = $session->capacity;
                $utilizationRate = $capacity > 0 ? round(($reserved / $capacity) * 100, 1) : 0.0;

                return (object) [
                    'session_id' => $session->id,
                    'training_title' => $session->training->title,
                    'starts_at' => $session->starts_at,
                    'capacity' => $capacity,
                    'reserved_seats' => $reserved,
                    'available_seats' => $session->availableSeats(),
                    'utilization_rate' => $utilizationRate,
                    'status' => $session->status->value,
                ];
            })
            ->sortByDesc('utilization_rate')
            ->values();
    }

    /**
     * 8. Pending-payment summary report.
     *
     * @return array{count: int, total_pending_cents: int, business_pending_cents: int, test_pending_cents: int, records: Collection}
     */
    public static function getPendingPaymentSummary(): array
    {
        $records = Payment::with(['registration.session.training', 'registration.user', 'registration.company'])
            ->where('status', PaymentStatus::Pending)
            ->where('currency', config('training.currency'))
            ->latest()
            ->get();

        $total = $records->sum('amount_cents');
        $testTotal = $records->filter(fn (Payment $payment): bool => $payment->isSandbox())->sum('amount_cents');

        return [
            'count' => $records->count(),
            'total_pending_cents' => $total,
            'business_pending_cents' => $total - $testTotal,
            'test_pending_cents' => $testTotal,
            'records' => $records,
        ];
    }

    /**
     * 8. Training completion summary report.
     */
    public static function getTrainingCompletionSummary(): Collection
    {
        return TrainingSession::with([
            'training', 'instructor',
            'registrations' => fn ($query) => $query->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed])
                ->with(['registrationParticipants.completionRecord', 'registrationParticipants.certificate']),
        ])
            ->where(fn ($query) => $query->whereIn('status', [SessionStatus::Completed, SessionStatus::Closed])
                ->orWhereNotNull('completion_finalized_at'))
            ->where('ends_at', '<=', now())
            ->latest('ends_at')
            ->get()
            ->map(function (TrainingSession $session) {
                $participants = $session->registrations->flatMap(fn (Registration $registration) => $registration->registrationParticipants)
                    ->whereNull('withdrawn_at');
                $confirmedCount = $participants->count();
                $completed = $participants->filter(fn (RegistrationParticipant $participant) => in_array(
                    $participant->completionRecord?->status, [TrainingCompletionStatus::Completed, TrainingCompletionStatus::Exempted], true
                ))->count();
                $validCertificates = $participants->filter(fn (RegistrationParticipant $participant) => $participant->certificate?->isValid())->count();
                $completionRate = $confirmedCount > 0 ? round(($completed / $confirmedCount) * 100, 1) : 0.0;

                return (object) [
                    'session_id' => $session->id,
                    'training_title' => $session->training->title,
                    'instructor' => $session->instructor?->name ?? 'Unassigned',
                    'completed_at' => $session->ends_at,
                    'enrolled_participants' => $confirmedCount,
                    'completed_participants' => $completed,
                    'valid_certificates' => $validCertificates,
                    'completion_rate' => $completionRate,
                    'is_completion_finalized' => $session->completion_finalized_at !== null,
                ];
            });
    }

    /**
     * Stream CSV export for a specified report slug.
     */
    public static function exportReportCsv(string $reportSlug, User $user, array $params = []): StreamedResponse
    {
        Gate::forUser($user)->authorize('reports.export');
        Gate::forUser($user)->authorize(self::definitions()[$reportSlug]['permission'] ?? 'reports.invalid');
        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'report.exported_csv',
            'subject_type' => ReportService::class,
            'subject_id' => 0,
            'metadata' => [
                'report' => $reportSlug,
                'params' => $params,
            ],
        ]);

        $filename = "report-{$reportSlug}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($reportSlug, $params, $user) {
            $handle = fopen('php://output', 'w');

            switch ($reportSlug) {
                case 'registrations':
                    $data = self::getRegistrationSummary($params['start_date'] ?? null, $params['end_date'] ?? null);
                    SafeCsv::writeRow($handle, ['Reference', 'Training Programme', 'Schedule Date', 'Registrant', 'Seats', 'Total (MYR)', 'Sponsorship', 'Status', 'Submitted At']);
                    foreach ($data['records'] as $r) {
                        SafeCsv::writeRow($handle, [
                            $r->reference,
                            $r->session?->training?->title ?? '—',
                            $r->session?->starts_at?->timezone(config('training.display_timezone'))->format('Y-m-d H:i') ?? '—',
                            $r->user?->name ?? '—',
                            $r->seat_count,
                            number_format($r->total_cents / 100, 2),
                            ucfirst((string) $r->sponsorship),
                            ucfirst(str_replace('_', ' ', $r->status->value)),
                            ($r->submitted_at ?? $r->created_at)?->timezone(config('training.display_timezone'))->format('Y-m-d H:i'),
                        ]);
                    }
                    break;

                case 'popularity':
                    $records = self::getProgrammePopularity();
                    SafeCsv::writeRow($handle, ['Programme Title', 'Category', 'Sessions', 'Registrations Count', 'Confirmed Seats', 'Confirmed registration fees incl. test bookings (MYR)']);
                    foreach ($records as $p) {
                        SafeCsv::writeRow($handle, [
                            $p->title,
                            $p->category,
                            $p->session_count,
                            $p->total_registrations,
                            $p->confirmed_seats,
                            number_format($p->total_revenue_cents / 100, 2),
                        ]);
                    }
                    break;

                case 'session_counts':
                    $records = self::getSessionRegistrationCounts();
                    SafeCsv::writeRow($handle, ['Session ID', 'Training Title', 'Schedule Date (MYT)', 'Venue', 'Capacity', 'Available Seats', 'Confirmed Seats', 'Pending Seats', 'Status']);
                    foreach ($records as $session) {
                        SafeCsv::writeRow($handle, [
                            $session->session_id,
                            $session->training_title,
                            $session->starts_at->timezone(config('training.display_timezone'))->format('Y-m-d H:i'),
                            $session->venue,
                            $session->capacity,
                            $session->available_seats,
                            $session->confirmed_seats,
                            $session->pending_seats,
                            ucfirst($session->status),
                        ]);
                    }
                    break;

                case 'capacity':
                    $records = self::getCapacityUtilizationReport();
                    SafeCsv::writeRow($handle, ['Session ID', 'Training Title', 'Schedule Date', 'Capacity', 'Reserved Seats', 'Available Seats', 'Utilization Rate (%)', 'Status']);
                    foreach ($records as $c) {
                        SafeCsv::writeRow($handle, [
                            $c->session_id,
                            $c->training_title,
                            $c->starts_at->timezone(config('training.display_timezone'))->format('Y-m-d H:i'),
                            $c->capacity,
                            $c->reserved_seats,
                            $c->available_seats,
                            $c->utilization_rate.'%',
                            ucfirst($c->status),
                        ]);
                    }
                    break;

                case 'company_sponsorship':
                    $records = self::getCompanySponsorshipReport($user);
                    SafeCsv::writeRow($handle, ['Company Name', 'SSM Reg No', 'Contact Person', 'Email', 'Total Registrations', 'Confirmed Registrations', 'Pending Approvals', 'Total Sponsored Seats', 'Total Billed (MYR)']);
                    foreach ($records as $cs) {
                        SafeCsv::writeRow($handle, [
                            $cs->company_name,
                            $cs->reg_no,
                            $cs->contact_person,
                            $cs->email,
                            $cs->total_registrations,
                            $cs->confirmed_registrations,
                            $cs->pending_approvals,
                            $cs->total_sponsored_seats,
                            number_format($cs->total_billed_cents / 100, 2),
                        ]);
                    }
                    break;

                case 'cancellations_rejections':
                    $data = self::getCancellationsAndRejectionsReport();
                    SafeCsv::writeRow($handle, ['Reference', 'Training Title', 'Registrant', 'Status', 'Seats', 'Reason', 'Updated At']);
                    foreach ($data['records'] as $cr) {
                        SafeCsv::writeRow($handle, [
                            $cr->reference,
                            $cr->session?->training?->title ?? '—',
                            $cr->user?->name ?? '—',
                            ucfirst($cr->status->value),
                            $cr->seat_count,
                            $cr->rejection_reason ?? $cr->cancellation_reason ?? '—',
                            $cr->updated_at->timezone(config('training.display_timezone'))->format('Y-m-d H:i'),
                        ]);
                    }
                    break;

                case 'pending_payments':
                    $data = self::getPendingPaymentSummary();
                    SafeCsv::writeRow($handle, ['Payment Reference', 'Registration Ref', 'Training Title', 'Registrant', 'Company', 'Amount (MYR)', 'Created At', 'Payment mode']);
                    foreach ($data['records'] as $pp) {
                        SafeCsv::writeRow($handle, [
                            $pp->reference,
                            $pp->registration?->reference ?? '—',
                            $pp->registration?->session?->training?->title ?? '—',
                            $pp->registration?->user?->name ?? '—',
                            $pp->registration?->company?->name ?? '—',
                            number_format($pp->amount_cents / 100, 2),
                            $pp->created_at->timezone(config('training.display_timezone'))->format('Y-m-d H:i'),
                            $pp->isSandbox() ? 'TEST' : 'Business',
                        ]);
                    }
                    break;

                case 'completions':
                    $records = self::getTrainingCompletionSummary();
                    SafeCsv::writeRow($handle, ['Session ID', 'Training Title', 'Instructor', 'Completed At', 'Enrolled Participants', 'Completed Participants', 'Valid Certificates', 'Completion Rate (%)', 'Completion Finalized']);
                    foreach ($records as $cp) {
                        SafeCsv::writeRow($handle, [
                            $cp->session_id,
                            $cp->training_title,
                            $cp->instructor,
                            $cp->completed_at ? $cp->completed_at->timezone(config('training.display_timezone'))->format('Y-m-d H:i') : '—',
                            $cp->enrolled_participants,
                            $cp->completed_participants,
                            $cp->valid_certificates,
                            $cp->completion_rate.'%',
                            $cp->is_completion_finalized ? 'Yes' : 'No',
                        ]);
                    }
                    break;

                default:
                    SafeCsv::writeRow($handle, ['Report not found']);
                    break;
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
