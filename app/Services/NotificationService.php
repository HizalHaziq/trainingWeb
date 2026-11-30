<?php

namespace App\Services;

use App\Mail\CertificateIssuedMail;
use App\Mail\CertificateRevokedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\PaymentResolutionRequiredMail;
use App\Mail\PendingPaymentInstructionsMail;
use App\Mail\RefundProcessedMail;
use App\Mail\RegistrationCancelledMail;
use App\Mail\RegistrationConfirmedMail;
use App\Mail\RegistrationReceivedMail;
use App\Mail\RegistrationRejectedMail;
use App\Mail\RegistrationStatusVerificationMail;
use App\Mail\SessionCancelledOrPostponedMail;
use App\Mail\TrainingFeedbackInvitationMail;
use App\Mail\TrainingWorkflowMail;
use App\Models\Certificate;
use App\Models\NotificationOutbox;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Registration;
use App\Models\TrainingEvaluation;
use App\Models\TrainingSession;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public static function sendRegistrationReceived(Registration $registration, bool $resend = false): ?NotificationOutbox
    {
        $registration->loadMissing(['user', 'session.training', 'registrationParticipants.participant', 'company']);
        $recipientEmail = self::resolvePrimaryEmail($registration);
        $name = self::resolvePrimaryName($registration);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'registration_received',
            subject: 'Registration Received — '.$registration->reference,
            mailable: new RegistrationReceivedMail($registration, $name),
            payload: ['registration_id' => $registration->id, 'reference' => $registration->reference],
            deduplicate: ! $resend
        );
    }

    public static function sendRegistrationConfirmed(Registration $registration, bool $resend = false): ?NotificationOutbox
    {
        $registration->loadMissing(['user', 'session.training', 'session.venue', 'registrationParticipants.participant', 'company']);
        $recipientEmail = self::resolvePrimaryEmail($registration);
        $name = self::resolvePrimaryName($registration);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'registration_confirmed',
            subject: 'Registration Confirmed — '.$registration->reference,
            mailable: new RegistrationConfirmedMail($registration, $name),
            payload: ['registration_id' => $registration->id, 'reference' => $registration->reference],
            deduplicate: ! $resend
        );
    }

    public static function sendRegistrationRejected(Registration $registration, ?string $reason = null, bool $resend = false): ?NotificationOutbox
    {
        $registration->loadMissing(['user', 'session.training', 'registrationParticipants.participant', 'company']);
        $recipientEmail = self::resolvePrimaryEmail($registration);
        $name = self::resolvePrimaryName($registration);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'registration_rejected',
            subject: 'Registration Update — '.$registration->reference,
            mailable: new RegistrationRejectedMail($registration, $reason, $name),
            payload: ['registration_id' => $registration->id, 'reference' => $registration->reference, 'reason' => $reason],
            deduplicate: ! $resend
        );
    }

    public static function sendRegistrationCancelled(Registration $registration, ?string $reason = null, bool $resend = false): ?NotificationOutbox
    {
        $registration->loadMissing(['user', 'session.training', 'registrationParticipants.participant', 'company']);
        $recipientEmail = self::resolvePrimaryEmail($registration);
        $name = self::resolvePrimaryName($registration);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'registration_cancelled',
            subject: 'Registration Cancelled — '.$registration->reference,
            mailable: new RegistrationCancelledMail($registration, $reason, $name),
            payload: ['registration_id' => $registration->id, 'reference' => $registration->reference, 'reason' => $reason],
            deduplicate: ! $resend
        );
    }

    public static function sendPendingPaymentInstructions(Registration $registration, bool $resend = false): ?NotificationOutbox
    {
        $registration->loadMissing(['user', 'session.training', 'registrationParticipants.participant', 'company']);
        $recipientEmail = self::resolvePrimaryEmail($registration);
        $name = self::resolvePrimaryName($registration);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'pending_payment_instructions',
            subject: 'Payment Instructions — '.$registration->reference,
            mailable: new PendingPaymentInstructionsMail($registration, $name),
            payload: ['registration_id' => $registration->id, 'reference' => $registration->reference],
            deduplicate: ! $resend
        );
    }

    public static function sendStatusVerification(string $email, string $verificationUrl, int $lifetimeMinutes = 30, bool $individual = false): void
    {
        self::dispatch(
            recipientEmail: $email,
            notificationType: 'status_verification',
            subject: $individual ? 'Sign in to My Training' : 'Secure Access Link — Training Certificates',
            mailable: new RegistrationStatusVerificationMail($email, $verificationUrl, $lifetimeMinutes, $individual),
            payload: [
                'encrypted_link' => Crypt::encryptString($verificationUrl),
                'retry_before' => now()->addMinutes($lifetimeMinutes)->timestamp,
                'minutes' => $lifetimeMinutes,
                'individual' => $individual,
            ]
        );
    }

    public static function sendWorkflowNotice(string $email, string $subject, string $message, string $url): void
    {
        if (blank($email)) {
            return;
        }

        self::dispatch($email, 'training_workflow', $subject, new TrainingWorkflowMail($subject, $message, $url), [
            'message' => $message, 'url' => $url, 'subject' => $subject,
        ]);
    }

    public static function sendCompanySettlementNotices(Registration $registration): void
    {
        $registration->loadMissing(['session.training', 'registrationParticipants.participant']);
        $email = $registration->companySnapshotAttribute('billing_email');
        if ($email) {
            self::sendWorkflowNotice($email, 'Company booking payment confirmed',
                'Stripe test payment was verified for booking '.$registration->reference.'. The receipt is available in the Company Portal.',
                route('company.registrations.payment', $registration->reference));
        }

        foreach ($registration->registrationParticipants->pluck('participant.email')->filter()->unique() as $recipient) {
            self::sendWorkflowNotice($recipient, 'Your training place is confirmed',
                'Your company has confirmed your place in '.$registration->session->training->title.' under booking '.$registration->reference.'.',
                route('trainings.show', $registration->session->training->slug));
        }
    }

    public static function sendSessionCancelledOrPostponed(TrainingSession $session, ?string $reason = null): void
    {
        $session->loadMissing(['training', 'registrations.user', 'registrations.company', 'registrations.registrationParticipants.participant']);

        foreach ($session->registrations as $reg) {
            if (in_array($reg->status->value, ['cancelled', 'rejected'], true)) {
                continue;
            }

            $recipients = [];

            $primaryEmail = self::resolvePrimaryEmail($reg);
            if ($primaryEmail) {
                $recipients[Str::lower(trim($primaryEmail))] = self::resolvePrimaryName($reg);
            }

            if ($reg->sponsorship === 'company') {
                $billingEmail = $reg->companySnapshotAttribute('billing_email');
                if ($billingEmail) {
                    $key = Str::lower(trim($billingEmail));
                    $recipients[$key] ??= $reg->companySnapshotAttribute('contact_person')
                        ?? $reg->companyDisplayName()
                        ?? 'Company Contact';
                }

                foreach ($reg->registrationParticipants as $attendee) {
                    if ($attendee->withdrawn_at !== null) {
                        continue;
                    }
                    $partEmail = $attendee->participant?->email;
                    if ($partEmail) {
                        $key = Str::lower(trim($partEmail));
                        $recipients[$key] ??= $attendee->participant?->full_name ?: 'Participant';
                    }
                }
            }

            foreach ($recipients as $recipientEmail => $name) {
                self::dispatch(
                    recipientEmail: $recipientEmail,
                    notificationType: 'session_cancelled_or_postponed',
                    subject: 'Important Notice — Training Session '.ucfirst($session->status->value),
                    mailable: new SessionCancelledOrPostponedMail($session, $reason, $name),
                    payload: [
                        'session_id' => $session->id,
                        'registration_id' => $reg->id,
                        'reason' => $reason,
                        'session_state' => $session->status->value,
                        'session_updated_at' => $session->updated_at?->toIso8601String(),
                    ]
                );
            }
        }
    }

    /** @param array<string, mixed> $payload */
    public static function dispatch(
        string $recipientEmail,
        string $notificationType,
        string $subject,
        Mailable $mailable,
        array $payload = [],
        bool $deduplicate = true,
    ): NotificationOutbox {
        $recipientEmail = Str::lower(trim($recipientEmail));
        $identity = $payload;
        if ($notificationType === 'feedback_invitation') {
            unset($payload['token']);
        }
        ksort($identity);
        $deliveryKey = $deduplicate
            ? hash('sha256', json_encode([$recipientEmail, $notificationType, $identity], JSON_THROW_ON_ERROR))
            : (string) Str::uuid();

        return Cache::lock('outbox:dispatch:'.$deliveryKey, 300)->block(10, function () use ($recipientEmail, $notificationType, $subject, $mailable, $payload, $deliveryKey): NotificationOutbox {
            $outbox = NotificationOutbox::where('recipient_email', $recipientEmail)
                ->where('notification_type', $notificationType)
                ->where('payload->_delivery_key', $deliveryKey)
                ->first();
            if ($outbox !== null) {
                return $outbox;
            }

            $outbox = NotificationOutbox::create([
                'recipient_email' => $recipientEmail,
                'notification_type' => $notificationType,
                'subject' => $subject,
                'payload' => array_merge($payload, ['_delivery_key' => $deliveryKey]),
                'status' => 'pending',
                'attempts' => 0,
            ]);

            self::deliver($outbox, $mailable);

            return $outbox;
        });
    }

    public static function retryOutbox(NotificationOutbox $outbox, int $maxAttempts = 3): bool
    {
        return Cache::lock('outbox:retry:'.$outbox->id, 300)->get(function () use ($outbox, $maxAttempts): bool {
            $current = $outbox->fresh();
            $isStalePending = $current !== null
                && $current->status === 'pending'
                && $current->updated_at !== null
                && $current->updated_at->lte(now()->subMinutes(10));
            if ($current === null || ($current->status !== 'failed' && ! $isStalePending) || $current->attempts >= $maxAttempts) {
                return false;
            }

            try {
                $mailable = self::rebuildMailable($current);
            } catch (Throwable $exception) {
                self::redactedFailure($current, $exception, 'The notification could not be rebuilt safely.');
                $current->increment('attempts');

                return false;
            }
            if ($mailable === null) {
                $current->increment('attempts');
                $current->update(['error_message' => 'The notification expired or its source record is unavailable.']);

                return false;
            }

            return self::deliver($current, $mailable);
        });
    }

    private static function deliver(NotificationOutbox $outbox, Mailable $mailable): bool
    {
        $outbox->increment('attempts');
        try {
            Mail::to($outbox->recipient_email)->send($mailable);
        } catch (Throwable $exception) {
            self::redactedFailure($outbox, $exception, 'The mail transport rejected or could not confirm delivery.');

            return false;
        }

        $outbox->update(['status' => 'sent', 'sent_at' => now(), 'error_message' => null]);

        return true;
    }

    private static function redactedFailure(NotificationOutbox $outbox, Throwable $exception, string $message): void
    {
        Log::warning('Notification processing failed.', ['outbox_id' => $outbox->id, 'exception_type' => $exception::class]);
        $outbox->update(['status' => 'failed', 'error_message' => $message]);
    }

    /**
     * Rebuild the original mailable for an outbox row from its stored payload.
     * Returns null when the referenced record no longer exists or the type is unknown.
     */
    protected static function rebuildMailable(NotificationOutbox $outbox): ?Mailable
    {
        $payload = $outbox->payload ?? [];
        $registration = fn (): ?Registration => isset($payload['registration_id']) ? Registration::find($payload['registration_id']) : null;
        $payment = fn (): ?Payment => isset($payload['payment_id']) ? Payment::with('registration')->find($payload['payment_id']) : null;
        $nameFor = fn (?Registration $reg): string => $reg ? self::resolvePrimaryName($reg) : 'Participant';

        return match ($outbox->notification_type) {
            'training_workflow' => new TrainingWorkflowMail($payload['subject'], $payload['message'], $payload['url']),
            'registration_received' => ($reg = $registration()) ? new RegistrationReceivedMail($reg, $nameFor($reg)) : null,
            'registration_confirmed' => ($reg = $registration()) ? new RegistrationConfirmedMail($reg, $nameFor($reg)) : null,
            'registration_rejected' => ($reg = $registration()) ? new RegistrationRejectedMail($reg, $payload['reason'] ?? null, $nameFor($reg)) : null,
            'registration_cancelled' => ($reg = $registration()) ? new RegistrationCancelledMail($reg, $payload['reason'] ?? null, $nameFor($reg)) : null,
            'pending_payment_instructions' => ($reg = $registration()) ? new PendingPaymentInstructionsMail($reg, $nameFor($reg)) : null,
            'status_verification' => self::rebuildStatusVerification($outbox),
            'session_cancelled_or_postponed' => ($session = isset($payload['session_id']) ? TrainingSession::find($payload['session_id']) : null)
                ? new SessionCancelledOrPostponedMail($session, $payload['reason'] ?? null)
                : null,
            'payment_received' => ($pay = $payment()) ? new PaymentReceivedMail($pay, $nameFor($pay->registration)) : null,
            'payment_failed' => ($pay = $payment()) ? new PaymentFailedMail($pay, $nameFor($pay->registration)) : null,
            'payment_resolution_required' => ($pay = $payment()) && ($reg = $registration())
                ? new PaymentResolutionRequiredMail($pay, $reg, $reg->resolution_reason ?? 'Manual resolution needed.')
                : null,
            'refund_processed' => ($refund = isset($payload['refund_id']) ? Refund::with('payment.registration')->find($payload['refund_id']) : null)
                ? new RefundProcessedMail($refund, $nameFor($refund->payment?->registration))
                : null,
            'certificate_issued' => ($cert = isset($payload['certificate_id']) ? Certificate::with('participant')->find($payload['certificate_id']) : null)
                ? new CertificateIssuedMail($cert, $cert->participant?->full_name ?? 'Participant')
                : null,
            'certificate_revoked' => ($cert = isset($payload['certificate_id']) ? Certificate::with('participant')->find($payload['certificate_id']) : null)
                ? new CertificateRevokedMail($cert, $cert->participant?->full_name ?? 'Participant')
                : null,
            'feedback_invitation' => ($eval = isset($payload['evaluation_id']) ? TrainingEvaluation::with('registrationParticipant.participant')->find($payload['evaluation_id']) : null)
                ? new TrainingFeedbackInvitationMail($eval, $eval->registrationParticipant?->participant?->full_name ?? 'Participant')
                : null,
            default => null,
        };
    }

    private static function rebuildStatusVerification(NotificationOutbox $outbox): ?Mailable
    {
        $payload = $outbox->payload;
        if (isset($payload['retry_before']) && $payload['retry_before'] <= now()->timestamp) {
            return null;
        }
        $url = isset($payload['encrypted_link'])
            ? Crypt::decryptString($payload['encrypted_link'])
            : ($payload['verification_url'] ?? null);

        return $url ? new RegistrationStatusVerificationMail($outbox->recipient_email, $url, $payload['minutes'] ?? 30, $payload['individual'] ?? false) : null;
    }

    /**
     * Retry all failed or stale-pending notifications up to max attempts.
     */
    public static function retryFailedNotifications(int $maxAttempts = 3, int $limit = 50): int
    {
        $failed = NotificationOutbox::query()
            ->where(function ($query): void {
                $query->where('status', 'failed')
                    ->orWhere(function ($stale): void {
                        $stale->where('status', 'pending')
                            ->where('updated_at', '<=', now()->subMinutes(10));
                    });
            })
            ->where('attempts', '<', $maxAttempts)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $successCount = 0;
        foreach ($failed as $outbox) {
            if (self::retryOutbox($outbox, $maxAttempts)) {
                $successCount++;
            }
        }

        return $successCount;
    }

    public static function sendPaymentReceived(Payment $payment): ?NotificationOutbox
    {
        $payment->loadMissing(['registration.user', 'registration.registrationParticipants.participant', 'registration.company']);
        $reg = $payment->registration;
        if (! $reg) {
            return null;
        }

        $recipientEmail = self::resolvePrimaryEmail($reg);
        $name = self::resolvePrimaryName($reg);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'payment_received',
            subject: 'Payment Received — '.$payment->reference,
            mailable: new PaymentReceivedMail($payment, $name),
            payload: ['payment_id' => $payment->id, 'reference' => $payment->reference]
        );
    }

    public static function sendPaymentFailed(Payment $payment): ?NotificationOutbox
    {
        $payment->loadMissing(['registration.user', 'registration.registrationParticipants.participant', 'registration.company']);
        $reg = $payment->registration;
        if (! $reg) {
            return null;
        }

        $recipientEmail = self::resolvePrimaryEmail($reg);
        $name = self::resolvePrimaryName($reg);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'payment_failed',
            subject: 'Payment Unsuccessful — '.$payment->reference,
            mailable: new PaymentFailedMail($payment, $name),
            payload: ['payment_id' => $payment->id, 'reference' => $payment->reference]
        );
    }

    public static function sendPaymentResolutionRequired(Payment $payment, Registration $registration): ?NotificationOutbox
    {
        $adminEmail = config('payment.receipts.company_email');
        if (! is_string($adminEmail) || ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $adminEmail,
            notificationType: 'payment_resolution_required',
            subject: 'ACTION REQUIRED: Payment Resolution Needed — '.$registration->reference,
            mailable: new PaymentResolutionRequiredMail($payment, $registration, $registration->resolution_reason ?? 'Manual resolution needed.'),
            payload: ['payment_id' => $payment->id, 'registration_id' => $registration->id]
        );
    }

    public static function sendRefundProcessed(Refund $refund): ?NotificationOutbox
    {
        $refund->loadMissing(['payment.registration.user', 'payment.registration.registrationParticipants.participant', 'payment.registration.company']);
        $reg = $refund->payment?->registration;
        if (! $reg) {
            return null;
        }

        $recipientEmail = self::resolvePrimaryEmail($reg);
        $name = self::resolvePrimaryName($reg);

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'refund_processed',
            subject: 'Refund Processed — '.$refund->reference,
            mailable: new RefundProcessedMail($refund, $name),
            payload: ['refund_id' => $refund->id, 'reference' => $refund->reference]
        );
    }

    public static function sendCertificateIssued(Certificate $certificate): ?NotificationOutbox
    {
        $certificate->loadMissing(['participant', 'training']);
        $recipientEmail = $certificate->participant?->email;
        $name = $certificate->participant?->full_name ?? 'Participant';

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'certificate_issued',
            subject: 'Official Certificate Issued — '.$certificate->number,
            mailable: new CertificateIssuedMail($certificate, $name),
            payload: ['certificate_id' => $certificate->id, 'number' => $certificate->number]
        );
    }

    public static function sendCertificateRevoked(Certificate $certificate): ?NotificationOutbox
    {
        $certificate->loadMissing(['participant', 'training']);
        $recipientEmail = $certificate->participant?->email;
        $name = $certificate->participant?->full_name ?? 'Participant';

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'certificate_revoked',
            subject: 'Certificate Revocation Notice — '.$certificate->number,
            mailable: new CertificateRevokedMail($certificate, $name),
            payload: ['certificate_id' => $certificate->id, 'number' => $certificate->number]
        );
    }

    public static function sendFeedbackInvitation(TrainingEvaluation $evaluation): ?NotificationOutbox
    {
        $evaluation->loadMissing(['registrationParticipant.participant', 'session.training']);
        $recipientEmail = $evaluation->registrationParticipant?->participant?->email;
        $name = $evaluation->registrationParticipant?->participant?->full_name ?? 'Participant';

        if (! $recipientEmail) {
            return null;
        }

        return self::dispatch(
            recipientEmail: $recipientEmail,
            notificationType: 'feedback_invitation',
            subject: 'Course Feedback & Evaluation — '.$evaluation->session->training->title,
            mailable: new TrainingFeedbackInvitationMail($evaluation, $name),
            payload: ['evaluation_id' => $evaluation->id, 'token' => $evaluation->token]
        );
    }

    protected static function resolvePrimaryEmail(Registration $registration): ?string
    {
        return $registration->user?->email
            ?? $registration->registrationParticipants->first()?->participant?->email
            ?? $registration->company?->billing_email;
    }

    protected static function resolvePrimaryName(Registration $registration): string
    {
        return $registration->registrationParticipants->first()?->participant?->full_name
            ?? $registration->user?->name
            ?? 'Participant';
    }
}
