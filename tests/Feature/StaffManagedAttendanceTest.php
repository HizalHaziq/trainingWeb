<?php

namespace Tests\Feature;

use App\Actions\RecordTrainingAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Filament\Pages\ManageTrainingCompletions;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\CertificateEligibilityService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StaffManagedAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_training_staff_can_record_and_correct_attendance_with_an_audit_history(): void
    {
        $staff = $this->staff(StaffRole::TrainingAdministrator);
        $participant = $this->confirmedParticipant();
        $session = $participant->registration->session;
        $payment = $participant->registration->payments()->create([
            'provider' => 'stripe',
            'status' => PaymentStatus::Succeeded,
            'environment' => 'test',
            'amount_cents' => 45000,
            'paid_amount_cents' => 45000,
            'currency' => 'MYR',
            'paid_at' => now(),
        ]);
        $action = TestAction::make('recordAttendance')->arguments(['participant' => $participant->id]);

        $this->actingAs($staff);
        $page = Livewire::withQueryParams(['session' => $session->id])->test(ManageTrainingCompletions::class);
        $page->assertSee('Edit attendance')
            ->callAction($action, data: ['status' => 'unknown'])
            ->assertHasFormErrors(['status'])
            ->call('unmountAction');
        $page->callAction($action, data: ['status' => 'absent'])->assertHasNoFormErrors();

        $record = $participant->attendance()->firstOrFail();
        $this->assertSame(AttendanceStatus::Absent, $record->status);
        $this->assertSame('manual', $record->check_in_method);
        $this->assertSame($staff->id, $record->recorded_by);
        $this->assertDatabaseHas('attendance_histories', [
            'attendance_record_id' => $record->id,
            'from_status' => null,
            'to_status' => 'absent',
            'changed_by_user_id' => $staff->id,
        ]);

        $page->callAction($action, data: ['status' => 'present']);
        $this->assertSame(AttendanceStatus::Absent, $record->fresh()->status);
        $page->call('unmountAction');
        $page->callAction($action, data: ['status' => 'present', 'reason' => 'Verified against the trainer roster.'])
            ->assertHasNoFormErrors()
            ->assertSee('Present');
        $page->callAction($action, data: ['status' => 'present'])->assertHasNoFormErrors();
        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseCount('attendance_histories', 2);
        $this->assertDatabaseHas('attendance_histories', [
            'attendance_record_id' => $record->id,
            'from_status' => 'absent',
            'to_status' => 'present',
            'reason' => 'Verified against the trainer roster.',
            'changed_by_user_id' => $staff->id,
        ]);

        $this->assertFalse(CertificateEligibilityService::evaluate($participant->fresh())['criteria']['completion']['passed']);
        $this->assertSame(PaymentStatus::Succeeded, $payment->fresh()->status);
        $this->assertDatabaseCount('certificates', 0);
        $page->call('approveCompletionAction', $participant->id);
        $this->assertTrue(CertificateEligibilityService::evaluate($participant->fresh())['criteria']['completion']['passed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'completion.approved', 'user_id' => $staff->id]);
    }

    public function test_finance_cannot_open_the_attendance_roster(): void
    {
        $this->actingAs($this->staff(StaffRole::FinanceStaff))
            ->get(route('filament.admin.pages.completions'))
            ->assertForbidden();
    }

    #[TestWith(['withdrawn'])]
    #[TestWith(['unconfirmed'])]
    #[TestWith(['another session'])]
    public function test_only_active_confirmed_participants_in_the_selected_session_can_be_recorded(string $condition): void
    {
        $staff = $this->staff(StaffRole::TrainingAdministrator);
        $participant = $this->confirmedParticipant();
        $session = $participant->registration->session;
        match ($condition) {
            'withdrawn' => $participant->update(['withdrawn_at' => now()]),
            'unconfirmed' => $participant->registration->update(['status' => RegistrationStatus::AwaitingPayment]),
            'another session' => $session = $this->confirmedParticipant()->registration->session,
        };

        $this->expectException(ModelNotFoundException::class);
        app(RecordTrainingAttendance::class)($session->id, $participant->id, AttendanceStatus::Present, $staff);
    }

    #[TestWith(['future'])]
    #[TestWith(['locked session'])]
    #[TestWith(['locked record'])]
    public function test_attendance_honors_session_timing_and_existing_locks(string $condition): void
    {
        $staff = $this->staff(StaffRole::TrainingAdministrator);
        $participant = $this->confirmedParticipant();
        $session = $participant->registration->session;
        $recordAttendance = app(RecordTrainingAttendance::class);
        match ($condition) {
            'future' => $session->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2)]),
            'locked session' => $session->update(['attendance_locked_at' => now(), 'attendance_locked_by' => $staff->id]),
            'locked record' => $participant->attendance()->create([
                'training_session_id' => $session->id,
                'recorded_by' => $staff->id,
                'recorded_at' => now(),
                'status' => AttendanceStatus::Present,
                'is_locked' => true,
            ]),
        };

        $this->expectException(BookingException::class);
        $recordAttendance($session->id, $participant->id, AttendanceStatus::Absent, $staff, 'Roster review');
    }

    private function confirmedParticipant(): RegistrationParticipant
    {
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
            'evaluation_required' => false,
        ]);
        $registration = Registration::factory()->for($session, 'session')->create([
            'status' => RegistrationStatus::Confirmed,
        ]);

        return $registration->registrationParticipants()->create([
            'participant_id' => Participant::factory()->create()->id,
            'fee_cents' => 45000,
        ]);
    }
}
