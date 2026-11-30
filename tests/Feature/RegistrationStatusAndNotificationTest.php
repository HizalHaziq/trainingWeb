<?php

namespace Tests\Feature;

use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Mail\PendingPaymentInstructionsMail;
use App\Mail\RegistrationCancelledMail;
use App\Mail\RegistrationConfirmedMail;
use App\Mail\RegistrationReceivedMail;
use App\Mail\RegistrationRejectedMail;
use App\Mail\RegistrationStatusVerificationMail;
use App\Mail\SessionCancelledOrPostponedMail;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationVerificationToken;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\RegistrationAccessService;
use App\Services\RegistrationStatusService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationStatusAndNotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_confirmation_and_secure_status_show_the_local_end_date_for_overnight_training(): void
    {
        $session = TrainingSession::factory()->create([
            'starts_at' => '2030-03-01 15:30:00',
            'ends_at' => '2030-03-01 17:30:00',
        ]);
        $registration = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $participant = Participant::factory()->create(['email' => $registration->user->email]);
        $registration->registrationParticipants()->create(['participant_id' => $participant->id, 'fee_cents' => 0]);
        $schedule = '01 Mar 2030, 23:30 – 02 Mar 2030, 01:30 MYT';

        $this->withSession(['registration_confirmed_'.$registration->reference => true])
            ->get(route('trainings.registration-confirmation', $registration->reference))
            ->assertOk()
            ->assertSee($schedule)
            ->assertSee('Your place is confirmed.')
            ->assertDontSee('Online payment is currently unavailable.');

        $code = RegistrationAccessService::issueForNewBooking($registration);
        $this->post(route('registration.status.access'), ['reference' => $registration->reference, 'access_code' => $code])
            ->assertRedirect(route('registration.status.result'));
        $this->get(route('registration.status.result'))->assertOk()->assertSee($schedule);
    }

    public function test_certificate_lookup_request_sends_certificate_verification_email(): void
    {
        Mail::fake();

        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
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
                ['full_name' => 'Sara Lee', 'email' => 'sara@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->post('/registration/status/request', ['email' => 'sara@example.test'])->assertNotFound();
        Mail::assertNotSent(RegistrationStatusVerificationMail::class);

        $response = $this->post(route('certificates.my.request'), ['email' => 'sara@example.test']);

        $response->assertRedirect();
        $response->assertSessionHas('status_sent');

        Mail::assertSent(RegistrationStatusVerificationMail::class, function ($mail) {
            return $mail->hasTo('sara@example.test')
                && str_contains($mail->verificationUrl, '/my-certificates/verify?token=');
        });

        $this->assertDatabaseHas('registration_verification_tokens', [
            'email' => 'sara@example.test',
        ]);
    }

    public function test_certificate_lookup_resists_email_enumeration(): void
    {
        Mail::fake();

        // Unknown email with no registrations
        $response = $this->post(route('certificates.my.request'), ['email' => 'unknown-person-99@nonexistent.test']);

        // Same redirect and identical flash message
        $response->assertRedirect();
        $response->assertSessionHas('status_sent');

        // No email sent
        Mail::assertNothingSent();

        // No token created
        $this->assertDatabaseMissing('registration_verification_tokens', [
            'email' => 'unknown-person-99@nonexistent.test',
        ]);
    }

    public function test_legacy_status_verification_token_is_single_use_and_grants_certificate_access_only(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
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
                ['full_name' => 'Verified User', 'email' => 'verified@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Request verification link
        RegistrationStatusService::requestVerificationLink('verified@example.test');

        $tokenRecord = RegistrationVerificationToken::where('email', 'verified@example.test')->latest()->firstOrFail();

        // 1. First visit with valid token -> success
        $response = $this->get('/registration/status/verify?token='.$tokenRecord->token);
        $response->assertRedirect(route('certificates.my'));
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertSessionHas('verified_certificate_access.email', 'verified@example.test');
        $response->assertSessionMissing('verified_status_email');

        $this->get(route('registration.status'))->assertOk()
            ->assertDontSee($reg->reference)->assertDontSee('Verified User');
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
        $this->get(route('payments.checkout', $reg->reference))->assertRedirect(route('registration.status'));

        // 2. Second visit with SAME token -> must be rejected as single-use
        $secondAttempt = $this->get('/registration/status/verify?token='.$tokenRecord->token);
        $secondAttempt->assertRedirect(route('certificates.my'));
        $secondAttempt->assertSessionHas('error');
    }

    public function test_expired_verification_token_is_rejected(): void
    {
        $token = RegistrationVerificationToken::create([
            'email' => 'expired@example.test',
            'token' => Str::random(64),
            'expires_at' => now()->subMinute(),
        ]);

        $response = $this->get('/registration/status/verify?token='.$token->token);
        $response->assertRedirect(route('certificates.my'));
        $response->assertSessionHas('error');
    }

    public function test_unauthorized_confirmation_access_is_protected(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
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
                ['full_name' => 'Secret Applicant', 'email' => 'secret@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // Attempting to directly visit someone else's confirmation without session authorization
        $response = $this->get("/registration/confirmation/{$reg->reference}");
        $response->assertRedirect(route('registration.status'));
        $response->assertSessionHas('error');

        // Authorized via session flash (as set upon submission)
        $authorizedResponse = $this->withSession(["registration_confirmed_{$reg->reference}" => true])
            ->get("/registration/confirmation/{$reg->reference}");
        $authorizedResponse->assertOk()->assertSee($reg->reference);
    }

    public function test_email_notifications_generated_for_all_events(): void
    {
        Mail::fake();

        $training = Training::factory()->create(['status' => TrainingStatus::Published, 'fee_cents' => 25000]);
        $session = TrainingSession::factory()->for($training)->create([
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
                ['full_name' => 'Notification Recipient', 'email' => 'notify@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        // 1. Registration received & pending payment sent
        Mail::assertSent(RegistrationReceivedMail::class);
        Mail::assertSent(PendingPaymentInstructionsMail::class);

        // 2. Confirmed notification
        NotificationService::sendRegistrationConfirmed($reg);
        Mail::assertSent(RegistrationConfirmedMail::class);

        // 3. Rejected notification
        NotificationService::sendRegistrationRejected($reg, 'Quota limit reached');
        Mail::assertSent(RegistrationRejectedMail::class);

        // 4. Cancelled notification
        NotificationService::sendRegistrationCancelled($reg, 'Cancelled by admin');
        Mail::assertSent(RegistrationCancelledMail::class);

        // 5. Session postponed/cancelled notification
        $session->update(['status' => SessionStatus::Postponed, 'status_note' => 'Venue maintenance']);
        NotificationService::sendSessionCancelledOrPostponed($session, 'Venue maintenance');
        Mail::assertSent(SessionCancelledOrPostponedMail::class);
    }

    public function test_email_delivery_failure_handling_records_outbox_without_failing_transaction(): void
    {
        // Force mail to fail
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('Connection to local mail service timed out'));

        $outbox = NotificationService::dispatch(
            recipientEmail: 'failure@example.test',
            notificationType: 'test_notification',
            subject: 'Test Subject',
            mailable: new RegistrationStatusVerificationMail('failure@example.test', 'http://example.test', 30)
        );

        $this->assertSame('failed', $outbox->status);
        $this->assertSame('The mail transport rejected or could not confirm delivery.', $outbox->error_message);
        $this->assertStringNotContainsString('Connection to local mail service timed out', $outbox->error_message);

        $this->assertDatabaseHas('notification_outbox', [
            'id' => $outbox->id,
            'status' => 'failed',
        ]);
    }

    public function test_audit_logs_created_on_registration_events(): void
    {
        $training = Training::factory()->create(['status' => TrainingStatus::Published]);
        $session = TrainingSession::factory()->for($training)->create([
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
                ['full_name' => 'Audited User', 'email' => 'audit@example.test', 'phone' => '+60123456789'],
            ],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'registration.created',
            'subject_type' => Registration::class,
            'subject_id' => $reg->id,
        ]);
    }
}
