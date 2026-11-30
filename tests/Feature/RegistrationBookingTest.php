<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\SeatReservation;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RegistrationBookingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_individual_registration_creates_booking_and_holds_seat(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 35000,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                [
                    'full_name' => 'Faris Danial',
                    'email' => 'faris@example.test',
                    'phone' => '+60123456789',
                    'job_title' => 'Safety Officer',
                    'id_number' => '950101-14-1234',
                ],
            ],
        ]);

        $this->assertInstanceOf(Registration::class, $registration);
        $this->assertStringStartsWith('REG-', $registration->reference);
        $this->assertSame(RegistrationStatus::AwaitingPayment, $registration->status);
        $this->assertSame(1, $registration->seat_count);
        $this->assertSame(35000, $registration->total_cents);
        $this->assertNotNull($registration->reservation_expires_at);

        // Assert SeatReservation created
        $this->assertDatabaseHas('seat_reservations', [
            'registration_id' => $registration->id,
            'training_session_id' => $session->id,
            'seat_count' => 1,
            'status' => ReservationStatus::Held->value,
        ]);

        // Assert Participant created
        $this->assertDatabaseHas('participants', [
            'full_name' => 'Faris Danial',
            'email' => 'faris@example.test',
            'id_number' => '950101-14-1234',
        ]);

        // Assert Pivot created
        $this->assertDatabaseHas('registration_participants', [
            'registration_id' => $registration->id,
            'fee_cents' => 35000,
        ]);

        // Assert Payment created in pending status
        $this->assertDatabaseHas('payments', [
            'registration_id' => $registration->id,
            'amount_cents' => 35000,
            'status' => 'pending',
        ]);

        // Assert available seats reduced
        $this->assertSame(9, $session->fresh()->availableSeats());
    }

    public function test_company_sponsored_registration_sets_awaiting_approval(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 50000,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 15,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Tech Synergy Sdn Bhd',
                'registration_number' => '202301099887',
                'billing_email' => 'accounts@techsynergy.test',
                'contact_person' => 'Dato Azman',
                'phone' => '+60388990011',
                'billing_address' => 'Level 12, Tower 1, Cyberjaya',
            ],
            'participants' => [
                [
                    'full_name' => 'Siti Khadijah',
                    'email' => 'siti@techsynergy.test',
                    'phone' => '+60198887766',
                    'job_title' => 'HR Specialist',
                ],
            ],
        ]);

        $this->assertSame(RegistrationStatus::AwaitingApproval, $registration->status);
        $this->assertSame('company', $registration->sponsorship);
        $this->assertNotNull($registration->company_id);

        $this->assertDatabaseHas('companies', [
            'id' => $registration->company_id,
            'name' => 'Tech Synergy Sdn Bhd',
            'registration_number' => '202301099887',
            'contact_person' => 'Dato Azman',
        ]);
    }

    public function test_group_registration_calculates_total_and_reserves_multiple_seats(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 20000,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Mega Construction Berhad',
                'registration_number' => '199801002233',
                'billing_email' => 'finance@megacon.test',
                'contact_person' => 'Mr Lee',
                'phone' => '+60311223344',
            ],
            'participants' => [
                ['full_name' => 'Worker 1', 'email' => 'w1@megacon.test', 'phone' => '+6011111111'],
                ['full_name' => 'Worker 2', 'email' => 'w2@megacon.test', 'phone' => '+6022222222'],
                ['full_name' => 'Worker 3', 'email' => 'w3@megacon.test', 'phone' => '+6033333333'],
            ],
        ]);

        $this->assertSame(3, $registration->seat_count);
        $this->assertSame(60000, $registration->total_cents);
        $this->assertSame(7, $session->fresh()->availableSeats());
        $this->assertCount(3, $registration->registrationParticipants);
    }

    public function test_group_registration_rejects_duplicate_emails_in_same_submission(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('distinct email address');

        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Participant A', 'email' => 'duplicate@example.test', 'phone' => '+60123456789'],
                ['full_name' => 'Participant B', 'email' => 'duplicate@example.test', 'phone' => '+60198765432'],
            ],
        ]);
    }

    public function test_draft_training_rejection(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Draft]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('not published');

        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Test User', 'email' => 'user@example.test', 'phone' => '+60123456789'],
            ],
        ]);
    }

    public function test_cancelled_session_rejection(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Cancelled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('cancelled');

        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Test User', 'email' => 'user@example.test', 'phone' => '+60123456789'],
            ],
        ]);
    }

    public function test_closed_registration_deadline_rejection(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->subDay(), // Deadline passed
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(4),
        ]);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('deadline for this session has passed');

        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Test User', 'email' => 'user@example.test', 'phone' => '+60123456789'],
            ],
        ]);
    }

    public function test_full_session_rejection(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 1,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        // First booking takes the only seat
        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User One', 'email' => 'one@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Second booking attempts to take a seat
        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('fully booked');

        BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User Two', 'email' => 'two@example.test', 'phone' => '+60198765432'],
            ],
        ]);
    }

    public function test_capacity_calculations_reflect_active_and_released_seats(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User 1', 'email' => 'u1@example.test', 'phone' => '+6011111111'],
                ['full_name' => 'User 2', 'email' => 'u2@example.test', 'phone' => '+6022222222'],
            ],
        ]);

        $this->assertSame(3, $session->fresh()->availableSeats());

        // Cancel reg1 -> seats released back
        BookingService::cancel($reg1, null, 'Applicant changed mind');

        $this->assertSame(5, $session->fresh()->availableSeats());
    }

    public function test_idempotency_key_reuse_prevents_duplicate_booking(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $key = 'client-idempotency-key-12345';

        $reg1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'idempotency_key' => $key,
            'participants' => [
                ['full_name' => 'User A', 'email' => 'ua@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Duplicate submission with same idempotency key
        $reg2 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'idempotency_key' => $key,
            'participants' => [
                ['full_name' => 'User A', 'email' => 'ua@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->assertSame($reg1->id, $reg2->id);
        $this->assertSame(4, $session->fresh()->availableSeats());
        $this->assertSame(1, Registration::where('idempotency_key', $key)->count());
    }

    public function test_free_training_registration_confirms_immediately(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 0,
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $registration = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Free Attendee', 'email' => 'free@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status);
        $this->assertNull($registration->reservation_expires_at);
        $this->assertDatabaseHas('seat_reservations', [
            'registration_id' => $registration->id,
            'status' => ReservationStatus::Committed->value,
        ]);
        // No payment row needed for free training
        $this->assertDatabaseMissing('payments', [
            'registration_id' => $registration->id,
        ]);
    }

    public function test_public_registration_page_and_mobile_workflow(): void
    {
        $training = Training::factory()->create([
            'status' => TrainingStatus::Published,
            'slug' => 'safety-course',
        ]);

        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        // Desktop and Mobile viewport access
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)'])
            ->get("/trainings/{$training->slug}/register/{$session->id}")
            ->assertOk()
            ->assertSee($training->title)
            ->assertSee('aria-label="Registration progress"', false)
            ->assertSee('aria-current="step"', false)
            ->assertSeeInOrder(['Session', 'Participants', 'Sponsorship', 'Review'])
            ->assertSee('Your selected session')
            ->assertSee('Continue to participants');
    }
}
