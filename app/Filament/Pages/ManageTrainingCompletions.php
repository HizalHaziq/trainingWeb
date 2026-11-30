<?php

namespace App\Filament\Pages;

use App\Actions\RecordTrainingAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingCompletionStatus;
use App\Exceptions\BookingException;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\RegistrationParticipant;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use App\Services\CourseEvaluationService;
use App\Services\NotificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use UnitEnum;

class ManageTrainingCompletions extends Page
{
    use WithFileUploads;

    protected static ?string $title = 'Training completions';

    protected static ?string $navigationLabel = 'Training Completions';

    protected static ?string $slug = 'completions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Results & Finance';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->can('certificates.view') ?? false)) {
            return null;
        }

        $pending = TrainingCompletionRecord::where('status', TrainingCompletionStatus::AwaitingReview)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    protected string $view = 'filament.pages.manage-completions';

    public ?int $sessionId = null;

    public ?int $manualUploadRegPartId = null;

    public mixed $manualCertificatePdf = null;

    public ?string $manualIssuedAt = null;

    public ?string $manualNotes = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('certificates.view') ?? false;
    }

    public function mount(): void
    {
        $sessionParam = request()->query('session');
        if ($sessionParam) {
            $this->sessionId = (int) $sessionParam;
        } else {
            // Find most recent completed or past session, or first session
            $session = TrainingSession::where('status', SessionStatus::Completed)->latest('ends_at')->first()
                ?? TrainingSession::where('ends_at', '<=', now())->latest('ends_at')->first()
                ?? TrainingSession::latest('id')->first();

            $this->sessionId = $session?->id;
        }

    }

    public function getSessionProperty(): ?TrainingSession
    {
        if (! $this->sessionId) {
            return null;
        }

        return TrainingSession::with([
            'training.category',
            'venue',
            'instructor',
            'completionFinalizedBy',
        ])->find($this->sessionId);
    }

    public function getSessionsProperty(): Collection
    {
        return TrainingSession::with('training')->orderByDesc('starts_at')->get();
    }

    public function getAttendeesProperty(): Collection
    {
        $session = $this->session;
        if (! $session) {
            return new Collection;
        }

        return RegistrationParticipant::query()->notWithdrawn()
            ->whereHas('registration', function ($q) use ($session) {
                $q->where('training_session_id', $session->id)
                    ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]);
            })
            ->with([
                'participant.company',
                'registration.company',
                'attendance',
                'completionRecord',
                'certificate',
                'evaluation',
            ])
            ->join('participants', 'registration_participants.participant_id', '=', 'participants.id')
            ->orderBy('participants.full_name')
            ->select('registration_participants.*')
            ->get();
    }

    public function selectSession(int $id): void
    {
        $this->sessionId = $id;
    }

    public function recordAttendanceAction(): Action
    {
        return Action::make('recordAttendance')
            ->authorize(fn (): bool => Gate::allows('create', AttendanceRecord::class))
            ->modalHeading('Record attendance')
            ->fillForm(function (array $arguments): array {
                $participant = $this->attendees->find($arguments['participant'] ?? null);
                abort_unless($participant instanceof RegistrationParticipant, 404);

                return ['status' => $participant->attendance?->status->value];
            })
            ->schema([
                Select::make('status')->label('Attendance status')->options(AttendanceStatus::class)
                    ->required()->rule(Rule::enum(AttendanceStatus::class)),
                Textarea::make('reason')->label('Reason (required for corrections)')->maxLength(500),
            ])
            ->action(function (array $data, array $arguments, RecordTrainingAttendance $recordAttendance, Action $action): void {
                $participant = $this->attendees->find($arguments['participant'] ?? null);
                abort_unless($participant instanceof RegistrationParticipant && $this->sessionId !== null, 404);

                try {
                    $recordAttendance($this->sessionId, $participant->id, $data['status'], auth()->user(), $data['reason'] ?? null);
                    unset($this->attendees);
                    Notification::make()->title('Attendance saved')->success()->send();
                } catch (BookingException|ValidationException $e) {
                    $message = $e instanceof ValidationException ? $e->errors()['reason'][0] : $e->getMessage();
                    Notification::make()->title('Cannot save attendance')->body($message)->danger()->send();
                    $action->halt();
                }
            });
    }

    public function syncSession(): void
    {
        Gate::authorize('certificates.manage');
        $session = $this->session;
        if (! $session) {
            return;
        }

        CertificateEligibilityService::batchSyncSession($session, auth()->user());
    }

    public function approveCompletionAction(int $regPartId): void
    {
        Gate::authorize('certificates.manage');

        $regPart = RegistrationParticipant::with('participant')
            ->whereHas('registration', fn ($q) => $q->where('training_session_id', $this->sessionId)
                ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]))
            ->find($regPartId);

        if (! $regPart) {
            Notification::make()->title('Participant not found in this session')->danger()->send();

            return;
        }

        try {
            CertificateEligibilityService::approveCompletion($regPart, auth()->user());

            Notification::make()
                ->title('Completion Confirmed')
                ->body("{$regPart->participant->full_name} has been confirmed as completed.")
                ->success()
                ->send();
        } catch (BookingException $e) {
            Notification::make()
                ->title('Cannot Confirm Completion')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function markNotCompletedAction(int $regPartId): void
    {
        Gate::authorize('certificates.manage');

        $regPart = RegistrationParticipant::with('participant')
            ->whereHas('registration', fn ($q) => $q->where('training_session_id', $this->sessionId)
                ->whereIn('status', [RegistrationStatus::Confirmed, RegistrationStatus::Completed]))
            ->find($regPartId);

        if (! $regPart) {
            Notification::make()->title('Participant not found in this session')->danger()->send();

            return;
        }

        try {
            CertificateEligibilityService::markNotCompleted($regPart, auth()->user());

            Notification::make()
                ->title('Marked Not Completed')
                ->body("{$regPart->participant->full_name} has been marked as not completed.")
                ->warning()
                ->send();
        } catch (BookingException $e) {
            Notification::make()
                ->title('Cannot Update Completion')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function issueCertificateAction(int $regPartId): void
    {
        if (! (auth()->user()?->can('certificates.manage') ?? false)) {
            Notification::make()->title('Permission Denied')->danger()->send();

            return;
        }

        $regPart = RegistrationParticipant::find($regPartId);
        if (! $regPart) {
            return;
        }

        try {
            $cert = CertificateEligibilityService::issueCertificate(
                regPart: $regPart,
                actor: auth()->user()
            );

            Notification::make()
                ->title('Certificate Issued')
                ->body("Certificate {$cert->number} generated successfully.")
                ->success()
                ->send();
        } catch (BookingException $e) {
            Notification::make()
                ->title('Cannot Issue Certificate')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function openManualUploadModal(int $regPartId): void
    {
        Gate::authorize('certificates.manage');

        $this->manualUploadRegPartId = $regPartId;
        $this->manualIssuedAt = now()->toDateString();
        $this->manualNotes = null;
        $this->manualCertificatePdf = null;
    }

    public function closeManualUploadModal(): void
    {
        $this->manualUploadRegPartId = null;
        $this->manualIssuedAt = null;
        $this->manualNotes = null;
        $this->manualCertificatePdf = null;
    }

    public function submitManualCertificateUpload(): void
    {
        Gate::authorize('certificates.manage');

        if (! $this->manualUploadRegPartId || ! $this->manualCertificatePdf instanceof UploadedFile) {
            Notification::make()
                ->title('PDF File Required')
                ->body('Select a valid PDF certificate file before uploading.')
                ->danger()
                ->send();

            return;
        }

        $regPart = RegistrationParticipant::query()
            ->whereHas('registration', fn ($q) => $q->where('training_session_id', $this->sessionId))
            ->find($this->manualUploadRegPartId);

        if (! $regPart) {
            Notification::make()->title('Participant not found in this session')->danger()->send();

            return;
        }

        try {
            $cert = CertificateEligibilityService::issueManualCertificate(
                regPart: $regPart,
                actor: auth()->user(),
                uploadedPdf: $this->manualCertificatePdf,
                options: [
                    'issued_at' => $this->manualIssuedAt,
                    'manual_notes' => $this->manualNotes,
                ]
            );

            $this->closeManualUploadModal();

            Notification::make()
                ->title('Manual Certificate Uploaded')
                ->body("Certificate {$cert->number} was validated, stored privately, and issued.")
                ->success()
                ->send();
        } catch (BookingException $e) {
            Notification::make()
                ->title('Cannot Upload Certificate')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function batchIssueEligible(): void
    {
        if (! (auth()->user()?->can('certificates.manage') ?? false)) {
            Notification::make()->title('Permission Denied')->danger()->send();

            return;
        }

        $session = $this->session;
        if (! $session) {
            return;
        }

        $attendees = $this->attendees;
        $count = 0;
        $errors = [];

        foreach ($attendees as $att) {
            if ($att->certificate && $att->certificate->isValid()) {
                continue;
            }

            $eval = CertificateEligibilityService::evaluate($att);
            if ($eval['is_eligible']) {
                try {
                    CertificateEligibilityService::issueCertificate($att, auth()->user());
                    $count++;
                } catch (\Throwable $e) {
                    $errors[] = $att->participant->full_name.': '.$e->getMessage();
                }
            }
        }

        if ($count > 0) {
            Notification::make()
                ->title('Batch Issuance Completed')
                ->body("Issued {$count} certificates for eligible participants.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('No Pending Eligible Participants')
                ->body('All eligible participants already have certificates, or no participants meet all required eligibility criteria.')
                ->info()
                ->send();
        }
    }

    public function lockCompletions(): void
    {
        Gate::authorize('certificates.manage');
        $session = $this->session;
        if (! $session) {
            return;
        }

        DB::transaction(function () use ($session): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            abort_unless($session->allowsCompletionReview(), 422, 'Only an ended session that took place can be finalized.');
            if ($session->completion_finalized_at !== null) {
                return;
            }

            $session->update([
                'completion_finalized_at' => now(),
                'completion_finalized_by' => auth()->id(),
                'status' => SessionStatus::Completed,
            ]);

            TrainingCompletionRecord::where('training_session_id', $session->id)
                ->update([
                    'is_locked' => true,
                    'locked_at' => now(),
                    'locked_by' => auth()->id(),
                ]);
            AuditLog::create(['user_id' => auth()->id(), 'event' => 'completion.session_finalized', 'subject_type' => TrainingSession::class, 'subject_id' => $session->id]);
        }, 5);

        Notification::make()
            ->title('Completions Finalized & Locked')
            ->body('Session completions have been sealed. Records are now locked.')
            ->success()
            ->send();
    }

    public function reopenCompletions(string $reason): void
    {
        Gate::authorize('certificates.manage');
        Validator::make(['reason' => $reason], ['reason' => ['required', 'string', 'min:5', 'max:1000']])->validate();
        $session = $this->session;
        if (! $session) {
            return;
        }

        DB::transaction(function () use ($session, $reason): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->completion_finalized_at === null) {
                return;
            }
            $session->update([
                'completion_finalized_at' => null,
                'completion_finalized_by' => null,
            ]);

            TrainingCompletionRecord::where('training_session_id', $session->id)
                ->update([
                    'is_locked' => false,
                    'reopened_at' => now(),
                    'reopened_by' => auth()->id(),
                    'reopen_reason' => $reason,
                ]);
            AuditLog::create(['user_id' => auth()->id(), 'event' => 'completion.session_reopened', 'subject_type' => TrainingSession::class, 'subject_id' => $session->id, 'metadata' => ['reason' => $reason]]);
        }, 5);

        Notification::make()
            ->title('Completions Reopened')
            ->body('Session completions unlocked for administrative adjustments.')
            ->warning()
            ->send();
    }

    public function sendFeedbackInvites(): void
    {
        Gate::authorize('certificates.manage');
        $session = $this->session;
        if (! $session) {
            return;
        }

        $attendees = $this->attendees;
        $accepted = 0;
        $needsReview = 0;

        foreach ($attendees as $att) {
            $eval = CourseEvaluationService::getOrCreateEvaluation($att);
            if (! $eval->isSubmitted()) {
                $outbox = NotificationService::sendFeedbackInvitation($eval);
                if ($outbox?->status === 'sent') {
                    $accepted++;
                } else {
                    $needsReview++;
                }
            }
        }

        Notification::make()
            ->title('Feedback invitation status')
            ->body("Accepted by the configured mail transport: {$accepted}. Missing recipient or delivery needing review: {$needsReview}.")
            ->color($needsReview > 0 ? 'warning' : 'success')
            ->send();
    }
}
