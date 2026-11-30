<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Models\NotificationOutbox;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RegistrationLifecycleAndConcurrencyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_staff_approves_registration_and_commits_seats(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $training = Training::factory()->create(['status' => TrainingStatus::Published, 'fee_cents' => 30000]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 10,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'company' => [
                'name' => 'Alpha Corp',
                'registration_number' => 'ALPHA-12345',
                'billing_email' => 'finance@alpha.test',
                'contact_person' => 'Mr Alpha',
                'phone' => '+60312345678',
            ],
            'participants' => [
                ['full_name' => 'Ali', 'email' => 'ali@alpha.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->assertSame(RegistrationStatus::AwaitingApproval, $reg->status);

        $approved = BookingService::approve($reg, $staff, 'All company documents verified');

        $this->assertSame(RegistrationStatus::AwaitingPayment, $approved->status);
        $this->assertSame('All company documents verified', $approved->admin_notes);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'registration.approved',
            'subject_type' => Registration::class,
            'subject_id' => $reg->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_staff_approval_fails_if_session_capacity_would_be_exceeded(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 2,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg1 = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'company' => ['name' => 'Corp A', 'registration_number' => 'CORP-A'],
            'participants' => [
                ['full_name' => 'P1', 'email' => 'p1@corp.test', 'phone' => '+6011111111'],
                ['full_name' => 'P2', 'email' => 'p2@corp.test', 'phone' => '+6022222222'],
            ],
        ]);

        // Another registration comes in and takes 1 seat (confirmed)
        Registration::factory()->create([
            'training_session_id' => $session->id,
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 10000,
        ]);

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('exceed the session capacity');

        BookingService::approve($reg1, $staff);
    }

    public function test_staff_rejects_registration_with_reason_and_releases_seats(): void
    {
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'company',
            'terms_accepted' => true,
            'company' => ['name' => 'Corp B', 'registration_number' => 'CORP-B'],
            'participants' => [
                ['full_name' => 'P3', 'email' => 'p3@corp.test', 'phone' => '+6033333333'],
            ],
        ]);

        $this->assertSame(4, $session->fresh()->availableSeats());

        $rejected = BookingService::reject($reg, $staff, 'Invalid SSM registration certificate');

        $this->assertSame(RegistrationStatus::Rejected, $rejected->status);
        $this->assertSame('Invalid SSM registration certificate', $rejected->rejection_reason);

        // Assert SeatReservation released
        $this->assertDatabaseHas('seat_reservations', [
            'registration_id' => $reg->id,
            'status' => ReservationStatus::Released->value,
            'release_reason' => 'Invalid SSM registration certificate',
        ]);

        // Assert seats returned to general pool
        $this->assertSame(5, $session->fresh()->availableSeats());

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'registration.rejected',
            'subject_id' => $reg->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_registration_cancellation_releases_seats(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'User X', 'email' => 'userx@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->assertSame(4, $session->fresh()->availableSeats());

        $cancelled = BookingService::cancel($reg, null, 'Schedule clash with another event');

        $this->assertSame(RegistrationStatus::Cancelled, $cancelled->status);
        $this->assertSame('Schedule clash with another event', $cancelled->cancellation_reason);
        $this->assertSame(5, $session->fresh()->availableSeats());

        $this->assertDatabaseHas('seat_reservations', [
            'registration_id' => $reg->id,
            'status' => ReservationStatus::Released->value,
        ]);
    }

    public function test_reservation_expiration_command_releases_held_seats(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Expired User', 'email' => 'expired@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Fast-forward hold expiry into the past
        $reg->update(['reservation_expires_at' => now()->subMinutes(10)]);
        SeatReservation::where('registration_id', $reg->id)->update(['expires_at' => now()->subMinutes(10)]);

        $this->assertSame(5, $session->fresh()->availableSeats()); // availableSeats already excludes expired holds

        // Run the console command
        Artisan::call('reservations:expire');

        $reg->refresh();
        $this->assertSame(RegistrationStatus::Cancelled, $reg->status);
        $this->assertStringContainsString('expired', strtolower($reg->cancellation_reason));

        $this->assertDatabaseHas('seat_reservations', [
            'registration_id' => $reg->id,
            'status' => ReservationStatus::Expired->value,
        ]);
    }

    public function test_expiry_versus_confirmation_race(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published, 'fee_cents' => 10000]);
        $session = TrainingSession::factory()->for($training)->create([
            'capacity' => 5,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $reg = BookingService::book([
            'session_id' => $session->id,
            'sponsorship' => 'self',
            'terms_accepted' => true,
            'participants' => [
                ['full_name' => 'Racer', 'email' => 'racer@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Confirmation commits and clears expiration
        BookingService::simulatePayment($reg);

        $reg->refresh();
        $this->assertSame(RegistrationStatus::Confirmed, $reg->status);
        $this->assertNull($reg->reservation_expires_at);

        // Running expiry should not touch this confirmed registration
        $expiredCount = BookingService::expireHeldReservations();
        $this->assertSame(0, $expiredCount);
        $this->assertSame(RegistrationStatus::Confirmed, $reg->fresh()->status);
    }

    public function test_simultaneous_last_seat_registration_concurrency_with_mysql(): void
    {
        // Commit the transaction started by DatabaseTransactions so external MySQL processes can see the session
        DB::commit();

        $category = TrainingCategory::factory()->create();
        $venue = Venue::factory()->create();
        $training = Training::factory()->for($category, 'category')->create([
            'status' => TrainingStatus::Published,
            'fee_cents' => 10000,
        ]);

        // Session with EXACTLY 1 capacity seat!
        $session = TrainingSession::factory()->for($training)->for($venue, 'venue')->create([
            'capacity' => 1,
            'status' => SessionStatus::Scheduled,
            'registration_deadline' => now()->addDays(5),
            'starts_at' => now()->addDays(10),
            'ends_at' => now()->addDays(10)->addHours(4),
        ]);

        $sessionId = $session->id;
        $basePath = base_path();
        $scriptPath = storage_path('framework/testing/concurrency_test_worker.php');
        $script = <<<PHP
<?php
putenv('APP_ENV=testing');
putenv('DB_DATABASE=company_training_testing');
\$_ENV['APP_ENV'] = 'testing';
\$_ENV['DB_DATABASE'] = 'company_training_testing';
\$_SERVER['APP_ENV'] = 'testing';
\$_SERVER['DB_DATABASE'] = 'company_training_testing';

require '{$basePath}/vendor/autoload.php';
\$app = require '{$basePath}/bootstrap/app.php';
\$kernel = \$app->make(Illuminate\Contracts\Console\Kernel::class);
\$kernel->bootstrap();

try {
    \$reg = \App\Services\BookingService::book([
        'session_id' => {$sessionId},
        'sponsorship' => 'self',
        'terms_accepted' => true,
        'participants' => [
            [
                'full_name' => 'Worker ' . \$argv[1],
                'email' => 'worker' . \$argv[1] . '@concurrency.test',
                'phone' => '+6012345678' . \$argv[1],
            ],
        ],
    ]);
    echo "SUCCESS:" . \$reg->id;
} catch (\App\Exceptions\BookingException \$e) {
    echo "FAILED:" . \$e->getMessage();
} catch (\Throwable \$e) {
    echo "ERROR:" . \$e->getMessage();
}
PHP;
        @mkdir(dirname($scriptPath), 0777, true);
        file_put_contents($scriptPath, $script);

        try {
            $phpBinary = (new PhpExecutableFinder)->find() ?: 'php';
            $env = ['APP_ENV' => 'testing', 'DB_DATABASE' => 'company_training_testing'];
            $proc1 = new Process([$phpBinary, $scriptPath, '1'], null, $env);
            $proc2 = new Process([$phpBinary, $scriptPath, '2'], null, $env);

            $proc1->start();
            $proc2->start();

            $proc1->wait();
            $proc2->wait();

            $out1 = $proc1->getOutput();
            $out2 = $proc2->getOutput();

            $successCount = (str_contains($out1, 'SUCCESS:') ? 1 : 0) + (str_contains($out2, 'SUCCESS:') ? 1 : 0);
            $failedCount = (str_contains($out1, 'FAILED:') ? 1 : 0) + (str_contains($out2, 'FAILED:') ? 1 : 0);

            $this->assertSame(1, $successCount, "Expected exactly 1 success. Out1: {$out1}, Out2: {$out2}, Err1: {$proc1->getErrorOutput()}, Err2: {$proc2->getErrorOutput()}");
            $this->assertSame(1, $failedCount, "Expected exactly 1 rejection due to capacity. Out1: {$out1}, Out2: {$out2}");

            // Verify in database: exactly 1 seat booked, 0 remaining
            $this->assertSame(0, $session->fresh()->availableSeats());
            $this->assertSame(1, Registration::where('training_session_id', $session->id)->count());
        } finally {
            @unlink($scriptPath);
            // Clean up test records respecting foreign keys and soft deletes
            $regIds = Registration::where('training_session_id', $sessionId)->pluck('id');
            Payment::whereIn('registration_id', $regIds)->forceDelete();
            RegistrationParticipant::whereIn('registration_id', $regIds)->forceDelete();
            SeatReservation::whereIn('registration_id', $regIds)->forceDelete();
            RegistrationStatusHistory::whereIn('registration_id', $regIds)->delete();
            DB::table('audit_logs')->where('subject_type', Registration::class)->whereIn('subject_id', $regIds)->delete();
            Registration::where('training_session_id', $sessionId)->forceDelete();
            Participant::where('email', 'like', '%@concurrency.test')->forceDelete();
            User::where('email', 'like', '%@concurrency.test')->forceDelete();
            NotificationOutbox::where('recipient_email', 'like', '%@concurrency.test')->delete();
            $session->forceDelete();
            $training->forceDelete();
            $venue->forceDelete();
            $category->forceDelete();
            // Re-open transaction for DatabaseTransactions trait teardown
            DB::beginTransaction();
        }
    }
}
