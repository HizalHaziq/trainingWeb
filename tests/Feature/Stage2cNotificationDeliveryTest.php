<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\RefundStatus;
use App\Models\Certificate;
use App\Models\NotificationOutbox;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Registration;
use App\Models\TrainingEvaluation;
use App\Models\TrainingSession;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * Stage 2C (AUD-012): local notification contract. These tests verify generation, recipient isolation,
 * escaping, retry and failure observability against the ARRAY transport only. They do NOT prove
 * inbox delivery; "sent" in the outbox means "accepted by the configured transport".
 */
class Stage2cNotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const HOSTILE = '<script>alert("stage2c")</script>';

    /** @var array<string, mixed> */
    private array $fx = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::extend('stage2c-failing', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new \RuntimeException('Simulated temporary SMTP outage');
            }

            public function __toString(): string
            {
                return 'stage2c-failing://';
            }
        });
        config(['mail.mailers.stage2c-failing' => ['transport' => 'stage2c-failing']]);
        config(['payment.receipts.company_email' => 'qa-finance@example.test']);
    }

    private function useTransport(string $mailer): void
    {
        config(['mail.default' => $mailer]);
        app('mail.manager')->forgetMailers();
    }

    /** @return list<Email> */
    private function sentMessages(): array
    {
        $transport = app('mail.manager')->mailer('array')->getSymfonyTransport();

        return $transport->messages()->map(fn (SentMessage $m) => $m->getOriginalMessage())->all();
    }

    private function fixtures(): void
    {
        $session = TrainingSession::factory()->create(['status' => 'scheduled', 'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(8), 'registration_deadline' => now()->addDays(5)]);
        $person = Participant::factory()->create(['full_name' => 'Stage2C Primary '.self::HOSTILE, 'email' => 'primary.recipient@example.test']);
        $registration = Registration::factory()->for($session, 'session')->create(['status' => 'awaiting_payment', 'total_cents' => 45000]);
        $regPart = $registration->registrationParticipants()->create(['participant_id' => $person->id, 'fee_cents' => 45000]);
        $payment = Payment::factory()->for($registration)->create(['status' => 'succeeded', 'paid_amount_cents' => 45000]);
        $certificate = Certificate::create([
            'registration_participant_id' => $regPart->id, 'training_session_id' => $session->id, 'training_id' => $session->training_id, 'participant_id' => $person->id, 'approved_by' => $this->staff()->id, 'number' => 'CERT-2026-S2C001',
            'status' => CertificateStatus::Valid, 'issued_at' => now(),
            'snapshot' => ['participant_name' => 'Stage2C', 'training_title' => 'Fictional Course'],
        ]);
        $evaluation = TrainingEvaluation::create([
            'training_session_id' => $session->id, 'registration_participant_id' => $regPart->id,
            'overall_rating' => 5, 'trainer_rating' => 5, 'content_rating' => 5, 'materials_rating' => 5,
            'facilities_rating' => 5, 'organization_rating' => 5, 'usefulness_rating' => 5, 'submitted_at' => now(),
        ]);
        $refund = Refund::create([
            'payment_id' => $payment->id, 'authorized_by' => $this->staff()->id, 'reference' => 'REF-S2C-'.Str::upper(Str::random(6)),
            'idempotency_key' => (string) Str::uuid(), 'amount_cents' => 1000, 'status' => RefundStatus::Approved, 'reason' => 'Fictional test refund',
        ]);
        // A decoy registration whose address must never receive any message from the fixture registration.
        $decoy = Participant::factory()->create(['email' => 'decoy.other-person@example.test']);
        $decoyReg = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed']);
        $decoyReg->registrationParticipants()->create(['participant_id' => $decoy->id, 'fee_cents' => 45000]);

        $this->fx = compact('session', 'registration', 'payment', 'certificate', 'evaluation', 'refund');
    }

    /** @return array<string, callable> keyed by outbox notification_type */
    private function senders(): array
    {
        return [
            'registration_received' => fn () => NotificationService::sendRegistrationReceived($this->fx['registration']),
            'registration_confirmed' => fn () => NotificationService::sendRegistrationConfirmed($this->fx['registration']),
            'registration_rejected' => fn () => NotificationService::sendRegistrationRejected($this->fx['registration'], 'Fictional reason'),
            'registration_cancelled' => fn () => NotificationService::sendRegistrationCancelled($this->fx['registration'], 'Fictional reason'),
            'pending_payment_instructions' => fn () => NotificationService::sendPendingPaymentInstructions($this->fx['registration']),
            'status_verification' => fn () => NotificationService::sendStatusVerification('primary.recipient@example.test', 'http://127.0.0.1/registration/status/verify?token=FIXTURE'),
            'session_cancelled_or_postponed' => fn () => NotificationService::sendSessionCancelledOrPostponed($this->fx['session']->refresh()->forceFill(['status' => 'postponed']), 'Fictional reason'),
            'payment_received' => fn () => NotificationService::sendPaymentReceived($this->fx['payment']),
            'payment_failed' => fn () => NotificationService::sendPaymentFailed($this->fx['payment']),
            'payment_resolution_required' => fn () => NotificationService::sendPaymentResolutionRequired($this->fx['payment'], $this->fx['registration']),
            'refund_processed' => fn () => NotificationService::sendRefundProcessed($this->fx['refund']),
            'certificate_issued' => fn () => NotificationService::sendCertificateIssued($this->fx['certificate']),
            'certificate_revoked' => fn () => NotificationService::sendCertificateRevoked($this->fx['certificate']),
            'feedback_invitation' => fn () => NotificationService::sendFeedbackInvitation($this->fx['evaluation']),
        ];
    }

    public function test_every_notification_type_is_recorded_sent_to_the_intended_recipient_only(): void
    {
        $this->fixtures();
        foreach ($this->senders() as $send) {
            $send();
        }

        $types = NotificationOutbox::pluck('notification_type')->unique()->sort()->values()->all();
        $missing = array_values(array_diff(array_keys($this->senders()), $types));
        $this->assertSame([], $missing, 'Notification types without an outbox record: '.implode(', ', $missing));
        $this->assertSame(['sent'], NotificationOutbox::pluck('status')->unique()->all());

        $messages = $this->sentMessages();
        $this->assertGreaterThanOrEqual(14, count($messages));
        foreach ($messages as $message) {
            $recipients = array_map(fn ($a) => $a->getAddress(), $message->getTo());
            $this->assertCount(1, $recipients, 'Exactly one recipient per message.');
            $this->assertEmpty($message->getCc());
            $this->assertEmpty($message->getBcc());
            $this->assertNotContains('decoy.other-person@example.test', $recipients);
            $this->assertStringNotContainsString('decoy.other-person@example.test', $message->toString());
        }
        $outboxSubjects = NotificationOutbox::pluck('subject')->all();
        foreach ($messages as $message) {
            $this->assertContains($message->getSubject(), $outboxSubjects, 'Recorded outbox subject must match the real message subject.');
        }
        $finance = collect($messages)->first(fn (Email $m) => str_starts_with((string) $m->getSubject(), 'ACTION REQUIRED'));
        $this->assertNotNull($finance);
        $this->assertSame(config('payment.receipts.company_email', 'finance@companytraining.test'), $finance->getTo()[0]->getAddress());
    }

    public function test_automatic_status_notices_are_idempotent_and_an_explicit_resend_is_recorded(): void
    {
        $this->fixtures();
        $first = NotificationService::sendRegistrationReceived($this->fx['registration']);
        $replay = NotificationService::sendRegistrationReceived($this->fx['registration']->fresh());
        $this->assertSame($first->id, $replay->id);
        $this->assertCount(1, $this->sentMessages());

        $resend = NotificationService::sendRegistrationReceived($this->fx['registration'], resend: true);
        $this->assertNotSame($first->id, $resend->id);
        $this->assertCount(2, $this->sentMessages());
    }

    public function test_lookup_link_is_encrypted_and_expired_link_is_not_retried(): void
    {
        $this->useTransport('stage2c-failing');
        $url = 'http://localhost/registration/status/verify?token=fictional-bearer-value';
        NotificationService::sendStatusVerification('recipient@example.test', $url, 5);
        $row = NotificationOutbox::where('notification_type', 'status_verification')->firstOrFail();
        $this->assertStringNotContainsString('fictional-bearer-value', $row->getRawOriginal('payload'));
        $this->assertStringNotContainsString('Simulated temporary SMTP outage', $row->error_message);

        $this->travel(6)->minutes();
        $this->useTransport('array');
        $this->assertSame(0, NotificationService::retryFailedNotifications());
        $this->assertCount(0, $this->sentMessages());
    }

    public function test_user_supplied_text_is_escaped_in_every_rendered_message(): void
    {
        $this->fixtures();
        foreach ($this->senders() as $send) {
            $send();
        }
        foreach ($this->sentMessages() as $message) {
            $html = (string) $message->getHtmlBody();
            $this->assertNotSame('', $html);
            $this->assertStringNotContainsString(self::HOSTILE, $html, 'Hostile markup must be HTML-escaped in: '.$message->getSubject());
        }
    }

    public function test_outbox_never_claims_inbox_delivery_only_transport_acceptance(): void
    {
        $this->fixtures();
        NotificationService::sendRegistrationReceived($this->fx['registration']);
        $statuses = NotificationOutbox::pluck('status')->unique()->all();
        $this->assertSame(['sent'], $statuses);
        $this->assertNotContains('delivered', $statuses);
        $this->assertNotContains('delivery_confirmed', $statuses);
    }

    public function test_feedback_retry_reference_omits_private_token(): void
    {
        $this->fixtures();
        $row = NotificationService::sendFeedbackInvitation($this->fx['evaluation']);
        $this->assertArrayNotHasKey('token', $row->payload);
        $this->assertSame($row->id, NotificationService::sendFeedbackInvitation($this->fx['evaluation'])->id);
    }

    public function test_stale_pending_outbox_record_is_recovered_while_fresh_pending_is_left_alone(): void
    {
        $this->fixtures();
        $reg = $this->fx['registration'];

        $stale = NotificationOutbox::create([
            'recipient_email' => 'stale@example.test',
            'notification_type' => 'registration_received',
            'subject' => 'Stale pending message',
            'payload' => ['registration_id' => $reg->id],
            'status' => 'pending',
            'attempts' => 0,
        ]);
        NotificationOutbox::whereKey($stale->id)->update(['updated_at' => now()->subMinutes(15)]);

        $fresh = NotificationOutbox::create([
            'recipient_email' => 'fresh@example.test',
            'notification_type' => 'registration_received',
            'subject' => 'Fresh in-flight message',
            'payload' => ['registration_id' => $reg->id],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $retried = NotificationService::retryFailedNotifications();
        $this->assertSame(1, $retried);
        $this->assertSame('sent', $stale->fresh()->status);
        $this->assertSame('pending', $fresh->fresh()->status);
    }

    public function test_missing_recipient_creates_neither_message_nor_outbox_record(): void
    {
        $this->fixtures();
        $certificate = $this->fx['certificate']->fresh();
        $certificate->setRelation('participant', null);
        $this->assertNull(NotificationService::sendCertificateIssued($certificate));
        $this->assertSame(0, NotificationOutbox::count());
        $this->assertCount(0, $this->sentMessages());
    }

    public function test_temporary_failure_is_recorded_and_every_type_is_redelivered_by_retry(): void
    {
        $this->fixtures();
        $this->useTransport('stage2c-failing');
        foreach ($this->senders() as $send) {
            $send();
        }
        $failed = NotificationOutbox::where('status', 'failed')->get();
        $missing = array_values(array_diff(array_keys($this->senders()), $failed->pluck('notification_type')->unique()->all()));
        $this->assertSame([], $missing, 'Types without a failed outbox row: '.implode(', ', $missing));
        $this->assertSame([1], $failed->pluck('attempts')->unique()->all());
        $this->assertNotEmpty($failed->first()->error_message);

        $this->useTransport('array');
        $redelivered = NotificationService::retryFailedNotifications(3, 100);

        $this->assertSame($failed->count(), $redelivered, 'Retry must be able to rebuild every notification type.');
        $this->assertSame(0, NotificationOutbox::where('status', 'failed')->count(), implode(', ', NotificationOutbox::where('status', 'failed')->pluck('notification_type')->unique()->all()));
        $this->assertSame([2], NotificationOutbox::pluck('attempts')->unique()->all());
        $this->assertCount($failed->count(), $this->sentMessages(), 'Each failed message is sent exactly once on retry.');
    }

    public function test_retry_is_bounded_and_a_sent_message_is_never_resent(): void
    {
        $this->fixtures();
        $this->useTransport('stage2c-failing');
        NotificationService::sendRegistrationReceived($this->fx['registration']);
        $sentBefore = NotificationService::sendRegistrationConfirmed($this->fx['registration']);
        $this->assertSame('failed', $sentBefore->status);

        $this->assertSame(0, NotificationService::retryFailedNotifications(3, 50));
        $this->assertSame(0, NotificationService::retryFailedNotifications(3, 50));
        $this->assertSame([3], NotificationOutbox::pluck('attempts')->unique()->all());
        $this->assertSame(0, NotificationService::retryFailedNotifications(3, 50), 'Attempts are capped; rows stay observable as failed.');
        $this->assertSame(['failed'], NotificationOutbox::pluck('status')->unique()->all());

        $this->useTransport('array');
        NotificationOutbox::query()->update(['status' => 'sent']);
        $this->assertSame(0, NotificationService::retryFailedNotifications(3, 50));
        $this->assertCount(0, $this->sentMessages());
    }

    public function test_overlapping_manual_retry_runs_cannot_double_send(): void
    {
        $this->fixtures();
        $this->useTransport('stage2c-failing');
        NotificationService::sendRegistrationReceived($this->fx['registration']);
        $this->useTransport('array');

        $held = Cache::lock('notifications:retry', 600);
        $this->assertTrue($held->get());
        $this->artisan('notifications:retry')->expectsOutputToContain('already running')->assertExitCode(0);
        $this->assertSame(1, NotificationOutbox::where('status', 'failed')->count());
        $this->assertCount(0, $this->sentMessages());
        $held->release();

        $this->artisan('notifications:retry')->expectsOutputToContain('Successfully redelivered 1')->assertExitCode(0);
        $this->assertCount(1, $this->sentMessages());
    }
}
