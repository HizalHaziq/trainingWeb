<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PostAuditRegistrationTransitionsTest extends TestCase
{
    use DatabaseTransactions;

    #[TestWith(['reject', 'approve'])]
    #[TestWith(['approve', 'reject'])]
    #[TestWith(['cancel', 'approve'])]
    #[TestWith(['approve', 'cancel'])]
    #[TestWith(['approve', 'approve'])]
    #[TestWith(['reject', 'reject'])]
    public function test_stale_administrative_decisions_do_not_override_the_latest_decision(string $firstAction, string $staleAction): void
    {
        $staff = $this->staff();
        $registration = $this->companyBooking();
        $stale = $registration->fresh();
        BookingService::{$firstAction}($registration, $staff, 'First authorized decision');
        $current = $registration->fresh();
        $historyCount = $current->statusHistories()->count();
        try {
            BookingService::{$staleAction}($stale, $staff, 'Stale decision');
            $this->fail('A stale administrative decision was accepted.');
        } catch (BookingException) {
            $this->assertSame($current->status, $registration->fresh()->status);
            $this->assertSame($historyCount, $current->statusHistories()->count());
            $this->assertSame($current->seatReservation->status, $registration->fresh()->seatReservation->status);
        }
    }

    public function test_a_fresh_review_can_reject_an_approved_booking_under_existing_rules(): void
    {
        $staff = $this->staff();
        $registration = $this->companyBooking();
        BookingService::approve($registration, $staff);
        $rejected = BookingService::reject($registration->fresh(), $staff, 'Reviewed current approved state');
        $this->assertSame(RegistrationStatus::Rejected, $rejected->status);
    }

    public function test_stale_simulation_cannot_revive_a_rejected_registration(): void
    {
        $staff = $this->staff();
        $registration = $this->companyBooking();
        $stale = $registration->fresh();
        BookingService::reject($registration, $staff, 'Rejected before payment simulation');
        $this->expectException(BookingException::class);
        BookingService::simulatePayment($stale, $staff);
    }

    #[TestWith(['reject'])]
    #[TestWith(['cancel'])]
    public function test_confirmation_dialog_cannot_override_a_decision_made_after_it_was_opened(string $staleAction): void
    {
        $staff = $this->staff();
        $registration = $this->companyBooking();
        $this->actingAs($staff);
        $component = Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
            ->mountAction(TestAction::make($staleAction));
        BookingService::approve($registration, $staff, 'New decision while other dialog was open');
        $component->setActionData(['reason' => 'Decision from an older dialog'])->callMountedAction();
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->fresh()->status);
        $this->assertSame(2, $registration->statusHistories()->count());
    }

    public function test_confirmation_dialog_rejects_an_invalid_reviewed_status(): void
    {
        $registration = $this->companyBooking();
        $this->actingAs($this->staff());
        Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
            ->mountAction(TestAction::make('reject'))
            ->setActionData(['reason' => 'Fictional review', 'reviewed_status' => 'invalid-state'])
            ->callMountedAction()->assertHasFormErrors(['reviewed_status']);
        $this->assertSame(RegistrationStatus::AwaitingApproval, $registration->fresh()->status);
    }

    private function companyBooking(): Registration
    {
        $training = Training::factory()->create(['status' => 'published', 'fee_cents' => 5000]);
        $session = TrainingSession::factory()->for($training)->create(['status' => 'open', 'capacity' => 10, 'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(4), 'registration_deadline' => now()->addDays(5)]);

        return BookingService::book(['session_id' => $session->id, 'sponsorship' => 'company', 'terms_accepted' => true, 'company' => ['name' => 'Fictional Lifecycle Company'], 'participants' => [['full_name' => 'Fictional Lifecycle Learner', 'email' => 'lifecycle@example.test']]]);
    }
}
