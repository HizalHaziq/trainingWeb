<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyVerificationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TrainingCompletionStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\NotificationOutbox;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use Filament\Widgets\Widget;

class WorkQueue extends Widget
{
    protected string $view = 'filament.widgets.work-queue';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('dashboard.view') ?? false;
    }

    protected function getViewData(): array
    {
        $items = [];
        $user = auth()->user();

        if ($user?->can('registrations.view')) {
            $items[] = [
                'label' => 'Pending registrations',
                'count' => Registration::whereIn('status', [RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval])->count(),
                'description' => 'Registrations awaiting staff review or corporate approval',
                'url' => route('filament.admin.resources.registrations.index', ['tab' => 'pending_approval']),
            ];
        }

        if ($user?->can('companies.view') && Company::supportsExtendedVerificationSchema()) {
            $items[] = [
                'label' => 'Companies awaiting verification',
                'count' => Company::where('verification_status', CompanyVerificationStatus::PendingVerification)->count(),
                'description' => 'New corporate organizations awaiting staff verification',
                'url' => route('filament.admin.resources.companies.index', ['tab' => 'pending_verification']),
            ];
        }

        if ($user?->can('certificates.view')) {
            $items[] = [
                'label' => 'Completions awaiting review',
                'count' => TrainingCompletionRecord::where('status', TrainingCompletionStatus::AwaitingReview)->count(),
                'description' => 'Confirm participant training completion and certificate eligibility',
                'url' => route('filament.admin.pages.completions'),
            ];
        }

        if ($user?->can('payments.view')) {
            $items[] = [
                'label' => 'Payment issues to review',
                'count' => Payment::needsFinanceReview()->count(),
                'description' => 'Flagged, mismatched or unresolved payment transactions',
                'url' => route('filament.admin.resources.payments.index', ['tab' => 'needs_review']),
            ];
        }

        if ($user?->can('sessions.view')) {
            $items[] = [
                'label' => 'Upcoming sessions',
                'count' => TrainingSession::upcoming()->count(),
                'description' => 'Scheduled, open or closed sessions ahead',
                'url' => route('filament.admin.resources.training-sessions.index', ['tab' => 'upcoming']),
            ];
        }

        if ($user?->can('participants.view')) {
            $items[] = [
                'label' => 'Participant records',
                'count' => Participant::count(),
                'description' => 'People registered in the participant directory',
                'url' => route('filament.admin.resources.participants.index'),
            ];
        }

        $deliveryFailures = $user?->can('audit.view')
            ? NotificationOutbox::query()
                ->where(function ($query): void {
                    $query->where('status', 'failed')
                        ->orWhere(function ($stale): void {
                            $stale->where('status', 'pending')
                                ->where('updated_at', '<=', now()->subMinutes(10));
                        });
                })
                ->latest('updated_at')
                ->limit(5)
                ->get(['id', 'notification_type', 'status', 'attempts', 'updated_at'])
            : collect();

        $scheduleChanges = $user?->can('sessions.manage')
            ? AuditLog::pendingScheduleFollowUp()
                ->oldest('id')
                ->limit(5)
                ->get(['id', 'subject_id', 'metadata', 'created_at'])
            : collect();

        $scheduleSessionTitles = $scheduleChanges->isNotEmpty()
            ? TrainingSession::with('training:id,title')
                ->whereIn('id', $scheduleChanges->pluck('subject_id')->all())
                ->get()
                ->mapWithKeys(fn (TrainingSession $s): array => [$s->id => $s->training?->title ?? ('Session #'.$s->id)])
            : collect();

        $pendingCoordinatorsCount = ($user?->can('companies.manage') && CompanyCoordinator::supportsCompanyPortalSchema())
            ? CompanyCoordinator::pendingApproval()->count()
            : 0;

        $resolutionBookingsCount = $user?->can('registrations.view')
            ? Registration::where('resolution_required', true)->count()
            : 0;

        return compact(
            'items',
            'deliveryFailures',
            'scheduleChanges',
            'scheduleSessionTitles',
            'pendingCoordinatorsCount',
            'resolutionBookingsCount',
        );
    }
}
