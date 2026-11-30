<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\SeatReservation;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Stage 2C (AUD-013): Isolated scheduler & background command reliability checks.
 * All time-based checks use Carbon::setTestNow() inside the disposable test environment.
 */
class Stage2cSchedulerReliabilityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_scheduled_tasks_exist_with_overlap_protection_and_documented_schedule(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $expected = [
            'media:cleanup --scan-orphans' => '0 * * * *',
            'reservations:expire' => '* * * * *',
            'notifications:retry' => '*/5 * * * *',
            'payments:reconcile' => '0 2 * * *',
        ];

        foreach ($expected as $command => $expression) {
            $event = $events->first(fn ($e) => str_contains((string) $e->command, $command));
            $this->assertNotNull($event, "Scheduled command [{$command}] must be registered.");
            $this->assertSame($expression, $event->expression);
            $this->assertTrue($event->withoutOverlapping, "Scheduled command [{$command}] must enforce withoutOverlapping().");
        }

        // Document UTC scheduler baseline vs display timezone (Asia/Kuala_Lumpur)
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Kuala_Lumpur', config('training.display_timezone'));
    }

    public function test_reservations_expire_releases_expired_holds_idempotently_and_preserves_protected_bookings(): void
    {
        Mail::fake();
        config(['payment.external_payments_enabled' => false]);

        $training = Training::factory()->create(['status' => TrainingStatus::Published, 'fee_cents' => 30000]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Open,
            'capacity' => 20,
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(6),
            'registration_deadline' => now()->addDays(5),
        ]);

        $makeReg = function (RegistrationStatus $status, ?Carbon $expiresAt, ReservationStatus $resStatus, PaymentStatus $payStatus) use ($session): Registration {
            $participant = Participant::factory()->create();
            $reg = Registration::factory()->for($session, 'session')->create([
                'status' => $status,
                'sponsorship' => 'self',
                'seat_count' => 1,
                'total_cents' => 30000,
                'currency' => 'MYR',
                'reservation_expires_at' => $expiresAt,
            ]);
            $reg->registrationParticipants()->create(['participant_id' => $participant->id, 'fee_cents' => 30000]);
            SeatReservation::create([
                'registration_id' => $reg->id,
                'training_session_id' => $session->id,
                'seat_count' => 1,
                'status' => $resStatus,
                'expires_at' => $expiresAt,
            ]);
            Payment::factory()->for($reg)->create(['status' => $payStatus, 'amount_cents' => 30000]);

            return $reg;
        };

        $expiredHold = $makeReg(RegistrationStatus::AwaitingPayment, now()->subMinutes(5), ReservationStatus::Held, PaymentStatus::Pending);
        $futureHold = $makeReg(RegistrationStatus::AwaitingPayment, now()->addMinutes(12), ReservationStatus::Held, PaymentStatus::Pending);
        $confirmedBooking = $makeReg(RegistrationStatus::Confirmed, null, ReservationStatus::Committed, PaymentStatus::Succeeded);
        $awaitingApproval = $makeReg(RegistrationStatus::AwaitingApproval, now()->subHour(), ReservationStatus::Held, PaymentStatus::Pending);

        // First run expires only the expired AwaitingPayment hold
        $this->artisan('reservations:expire')->expectsOutputToContain('Expired 1 seat reservation(s).')->assertExitCode(0);

        // Second consecutive run is strictly idempotent
        $this->artisan('reservations:expire')->expectsOutputToContain('Expired 0 seat reservation(s).')->assertExitCode(0);

        $this->assertSame(RegistrationStatus::Cancelled, $expiredHold->fresh()->status);
        $this->assertSame(ReservationStatus::Expired, SeatReservation::where('registration_id', $expiredHold->id)->firstOrFail()->status);
        $this->assertSame(PaymentStatus::Cancelled, $expiredHold->payments()->firstOrFail()->status);
        $this->assertSame(1, AuditLog::where('event', 'reservation.expired')->where('subject_id', $expiredHold->id)->count());

        // Protected bookings remain untouched
        $this->assertSame(RegistrationStatus::AwaitingPayment, $futureHold->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $confirmedBooking->fresh()->status);
        $this->assertSame(ReservationStatus::Committed, SeatReservation::where('registration_id', $confirmedBooking->id)->firstOrFail()->status);
        $this->assertSame(PaymentStatus::Succeeded, $confirmedBooking->payments()->firstOrFail()->status);
        $this->assertSame(RegistrationStatus::AwaitingApproval, $awaitingApproval->fresh()->status);

        // Advancing simulated clock releases the previously future hold once its window lapses
        Carbon::setTestNow(now()->addMinutes(20));
        $this->artisan('reservations:expire')->expectsOutputToContain('Expired 1 seat reservation(s).')->assertExitCode(0);
        $this->assertSame(RegistrationStatus::Cancelled, $futureHold->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $confirmedBooking->fresh()->status);
    }

    public function test_sponsored_expiry_applies_only_to_eligible_bookings_after_the_cutover(): void
    {
        Mail::fake();
        config(['training.company_approval_expiry_from' => now()->subHour()->toDateTimeString()]);
        $session = TrainingSession::factory()->create(['capacity' => 5]);
        $company = Company::factory()->create();

        $makeBooking = function (RegistrationStatus $status, bool $historical, bool $expired) use ($session, $company): Registration {
            $expiresAt = $expired ? now()->subMinute() : now()->addMinute();
            $booking = Registration::factory()->for($session, 'session')->create([
                'status' => $status,
                'sponsorship' => 'company',
                'company_id' => $company->id,
                'seat_count' => 1,
                'submitted_at' => $historical ? now()->subDay() : now()->subMinutes(10),
                'reservation_expires_at' => $expiresAt,
            ]);
            SeatReservation::create([
                'registration_id' => $booking->id,
                'training_session_id' => $session->id,
                'seat_count' => 1,
                'status' => $status === RegistrationStatus::Confirmed ? ReservationStatus::Committed : ReservationStatus::Held,
                'expires_at' => $expiresAt,
            ]);

            return $booking;
        };

        $historical = $makeBooking(RegistrationStatus::AwaitingApproval, true, true);
        $expired = $makeBooking(RegistrationStatus::AwaitingApproval, false, true);
        $pending = $makeBooking(RegistrationStatus::AwaitingApproval, false, false);
        $confirmed = $makeBooking(RegistrationStatus::Confirmed, false, true);
        $this->assertSame(2, TrainingSession::withReservedSeats()->findOrFail($session->id)->availableSeats());
        $this->assertSame(2, $session->availableSeats());

        try {
            BookingService::approve($expired, $this->staff());
            $this->fail('An expired sponsored booking cannot be approved.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('hold has expired', $exception->getMessage());
        }

        $this->artisan('reservations:expire')->expectsOutputToContain('Expired 1 seat reservation(s).')->assertSuccessful();
        $this->artisan('reservations:expire')->expectsOutputToContain('Expired 0 seat reservation(s).')->assertSuccessful();
        $this->assertSame(ReservationStatus::Expired, $expired->seatReservation()->firstOrFail()->status);
        $this->assertSame(RegistrationStatus::Cancelled, $expired->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingApproval, $historical->fresh()->status);
        $this->assertSame(RegistrationStatus::AwaitingApproval, $pending->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $confirmed->fresh()->status);
        $this->assertSame(2, $session->availableSeats());
    }

    public function test_scheduler_database_tables_and_retry_mutex_recover_cleanly(): void
    {
        // Confirm database has required framework queue/job/cache tables without queued job backlog
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('jobs'));
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('failed_jobs'));
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('cache_locks'));

        // Simulate an active overlap mutex held by a running retry process, then clean release
        $lock = Cache::lock('notifications:retry', 60);
        $this->assertTrue($lock->get());
        $this->artisan('notifications:retry')->expectsOutputToContain('already running')->assertExitCode(0);
        $lock->release();

        // After lock release (or TTL expiration), retry resumes normally
        $this->artisan('notifications:retry')->expectsOutputToContain('Successfully redelivered 0 notification(s).')->assertExitCode(0);
    }
}
