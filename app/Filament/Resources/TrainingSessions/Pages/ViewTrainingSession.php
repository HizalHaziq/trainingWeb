<?php

namespace App\Filament\Resources\TrainingSessions\Pages;

use App\Actions\DuplicateTrainingSession;
use App\Actions\UpdateTrainingSessionSchedule;
use App\Enums\SessionStatus;
use App\Filament\Resources\TrainingSessions\TrainingSessionResource;
use App\Models\AuditLog;
use App\Models\TrainingSession;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

class ViewTrainingSession extends ViewRecord
{
    protected static string $resource = TrainingSessionResource::class;

    protected function resolveRecord(int|string $key): Model
    {
        return TrainingSession::query()
            ->with(['training.category', 'venue', 'instructor'])
            ->withSeatMetrics()
            ->findOrFail($key);
    }

    public function getTitle(): string
    {
        /** @var TrainingSession $record */
        $record = $this->getRecord();

        return ($record->training?->title ?? 'Training Session').' — '.$record->displayDate();
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Session'),
            Action::make('completions')
                ->label('Training Completions')
                ->color('gray')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn (): bool => auth()->user()?->can('certificates.view') ?? false)
                ->url(fn (): string => route('filament.admin.pages.completions', ['session' => $this->getRecord()->getKey()])),
            Action::make('record_follow_up')
                ->label('Record schedule follow-up')
                ->authorize('update')
                ->visible(fn (): bool => AuditLog::pendingScheduleFollowUp()->where('subject_id', $this->getRecord()->id)->exists())
                ->schema([
                    Select::make('change')->label('Pending change')->required()
                        ->options(fn (): array => AuditLog::pendingScheduleFollowUp()->where('subject_id', $this->getRecord()->id)
                            ->orderBy('id')->get()->mapWithKeys(fn ($change): array => [$change->id => '#'.$change->id.' · '.$change->metadata['reason']])->all()),
                    Textarea::make('notes')->label('How were the affected bookings followed up?')->required()->maxLength(500),
                ])
                ->action(function (array $data): void {
                    app(UpdateTrainingSessionSchedule::class)->completeFollowUp($this->getRecord(), (int) $data['change'], auth()->user(), $data['notes']);
                    Notification::make()->title('Schedule follow-up recorded')->success()->send();
                }),
            ActionGroup::make([
                Action::make('duplicate')
                    ->label('Duplicate as Draft')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalHeading('Duplicate Training Session')
                    ->modalDescription('Create a draft copy of this session schedule. Existing registrations are not copied.')
                    ->action(function (): void {
                        /** @var TrainingSession $record */
                        $record = $this->getRecord();
                        $copy = app(DuplicateTrainingSession::class)->handle($record);
                        Notification::make()->title('Draft session copy created')->success()->send();
                        $this->redirect(TrainingSessionResource::getUrl('edit', ['record' => $copy]));
                    }),
                ...collect([
                    SessionStatus::Open,
                    SessionStatus::Closed,
                    SessionStatus::Postponed,
                    SessionStatus::Cancelled,
                ])->map(fn (SessionStatus $status): Action => Action::make($status->value)
                    ->label(match ($status) {
                        SessionStatus::Open => 'Open Registration',
                        SessionStatus::Closed => 'Close Registration',
                        SessionStatus::Cancelled => 'Cancel Session',
                        default => 'Postpone Session',
                    })
                    ->icon(match ($status) {
                        SessionStatus::Open => Heroicon::OutlinedLockOpen,
                        SessionStatus::Closed => Heroicon::OutlinedLockClosed,
                        SessionStatus::Cancelled => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedClock,
                    })
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->color(match ($status) {
                        SessionStatus::Open => 'success',
                        SessionStatus::Cancelled => 'danger',
                        default => 'warning',
                    })
                    ->visible(function () use ($status): bool {
                        /** @var TrainingSession $record */
                        $record = $this->getRecord();

                        return $record->status !== $status && $record->status !== SessionStatus::Completed;
                    })
                    ->schema(in_array($status, [SessionStatus::Cancelled, SessionStatus::Postponed], true) ? [
                        Textarea::make('status_note')
                            ->label('Reason for change')
                            ->required()
                            ->maxLength(2000),
                    ] : [])
                    ->modalDescription('Update session schedule availability. Existing registrations and payment records are retained for staff review.')
                    ->action(function (array $data) use ($status): void {
                        /** @var TrainingSession $record */
                        $record = $this->getRecord();
                        Gate::authorize('update', $record);
                        app(UpdateTrainingSessionSchedule::class)->handle($record, [
                            'status' => $status,
                            'status_note' => $data['status_note'] ?? $record->status_note,
                        ], auth()->user());
                        $this->refreshFormData(['status', 'status_note']);
                        Notification::make()->title('Session status updated to '.ucfirst($status->value))->success()->send();
                    })),
            ])
                ->label('More')
                ->button()
                ->color('gray'),
        ];
    }
}
