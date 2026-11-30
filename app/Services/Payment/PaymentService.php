<?php

namespace App\Services\Payment;

use App\DTOs\Payment\BillCreationRequest;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReconciliationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Registration;
use App\Models\RegistrationStatusHistory;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public const ONLINE_PAYMENT_UNAVAILABLE = 'Online payment is currently unavailable. You can still view your registration and payment status. Please contact the training team if you need assistance.';

    public static function isCheckoutAvailable(?string $provider = null): bool
    {
        if (! config('payment.external_payments_enabled', false)) {
            return false;
        }

        $resolvedProvider = $provider ?? config('payment.default');

        if (app()->isProduction()) {
            return match ($resolvedProvider) {
                'billplz' => (bool) config('payment.live_enabled', false)
                    && config('payment.gateways.billplz.mode') === 'live'
                    && filled(config('payment.gateways.billplz.api_key'))
                    && filled(config('payment.gateways.billplz.collection_id'))
                    && filled(config('payment.gateways.billplz.x_signature_key')),
                default => false,
            };
        }

        return match ($resolvedProvider) {
            'stripe' => app(StripeGateway::class)->isConfigured(),
            'billplz' => filled(config('payment.gateways.billplz.api_key'))
                && filled(config('payment.gateways.billplz.collection_id')),
            'fake', 'simulated' => (bool) config('payment.gateways.simulated.enabled', false),
            default => false,
        };
    }

    public static function assertCheckoutAvailable(?string $provider = null): void
    {
        if (! self::isCheckoutAvailable($provider)) {
            throw new PaymentException(self::ONLINE_PAYMENT_UNAVAILABLE);
        }
    }

    public static function checkoutProvider(Registration $registration): string
    {
        if ($registration->requiresCompanyApproval() || $registration->payments()->where('provider', 'stripe')
            ->where('metadata->individual_checkout', true)->exists()) {
            return 'stripe';
        }

        return (string) config('payment.default');
    }

    /** Apply a provider-verified paid bill using the same rules for callbacks and reconciliation. */
    public static function recordVerifiedBill(Payment $expected, int $received, string $billId, ?string $transactionId = null): ReconciliationStatus
    {
        return DB::transaction(function () use ($expected, $received, $billId, $transactionId): ReconciliationStatus {
            $sessionId = Registration::whereKey($expected->registration_id)->value('training_session_id');
            $session = TrainingSession::whereKey($sessionId)->lockForUpdate()->firstOrFail();
            $registration = Registration::whereKey($expected->registration_id)->where('training_session_id', $session->id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($expected->id)->where('registration_id', $registration->id)->lockForUpdate()->firstOrFail();
            if (in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true)) {
                return $payment->reconciliation_status ?? ReconciliationStatus::Unreconciled;
            }

            $otherSeats = (int) $session->registrations()->whereKeyNot($registration->id)->occupyingSeats()->lockForUpdate()->pluck('seat_count')->sum();
            $mismatch = $received <= 0 || $received !== $payment->amount_cents || $received !== $registration->total_cents
                || $payment->currency !== $registration->currency;
            $reason = match (true) {
                $mismatch => 'Amount mismatch. Finance must reconcile the reported amount against the booking.',
                $registration->requiresResolution() => $registration->resolution_reason ?: 'Finance review is pending.',
                in_array($payment->reconciliation_status, [ReconciliationStatus::Flagged, ReconciliationStatus::RequiresResolution, ReconciliationStatus::Mismatched], true) => 'Previously flagged for Finance review.',
                ! in_array($registration->status, [RegistrationStatus::Pending, RegistrationStatus::AwaitingPayment], true) => 'Payment received while registration was '.$registration->status->value.'.',
                ! in_array($session->status, [SessionStatus::Open, SessionStatus::Scheduled], true) || ! $session->starts_at->isFuture() => 'Payment received for an unavailable session.',
                $otherSeats + $registration->seat_count > $session->capacity => 'Insufficient capacity. Review the seat hold expiry and received payment.',
                $registration->payments()->whereKeyNot($payment->id)->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Refunded])->exists() => 'Another settlement exists for this booking.',
                default => null,
            };
            $outcome = $mismatch ? ReconciliationStatus::Mismatched : ($reason ? ReconciliationStatus::RequiresResolution : ReconciliationStatus::Matched);
            $payment->update([
                'status' => $received > 0 ? PaymentStatus::Succeeded : $payment->status, 'paid_at' => $received > 0 ? now() : $payment->paid_at, 'paid_amount_cents' => $received,
                'provider_transaction_id' => $transactionId ?: $billId, 'reconciliation_status' => $outcome,
                'failure_reason' => $reason, 'reconciled_at' => now(),
            ]);
            if ($received > 0) {
                $payment->attempts()->where('bill_id', $billId)->update(['status' => PaymentAttemptStatus::Paid, 'completed_at' => now()]);
            }
            AuditLog::create(['event' => $reason ? 'payment.requires_review' : 'payment.settled', 'subject_type' => Payment::class,
                'subject_id' => $payment->id, 'metadata' => ['registration' => $registration->reference, 'bill_id' => $billId, 'amount_cents' => $received, 'reason' => $reason]]);
            if ($reason !== null) {
                $registration->update(['resolution_required' => true, 'resolution_reason' => $reason]);

                return $outcome;
            }

            $from = $registration->status;
            $registration->update(['status' => RegistrationStatus::Confirmed, 'reservation_expires_at' => null]);
            SeatReservation::updateOrCreate(['registration_id' => $registration->id], ['training_session_id' => $session->id,
                'seat_count' => $registration->seat_count, 'status' => ReservationStatus::Committed, 'expires_at' => null, 'committed_at' => now()]);
            RegistrationStatusHistory::create(['registration_id' => $registration->id, 'from_status' => $from->value,
                'to_status' => RegistrationStatus::Confirmed->value, 'reason' => 'Verified provider bill '.$billId]);
            ReceiptService::generateReceipt($payment);
            DB::afterCommit(function () use ($registration, $payment): void {
                NotificationService::sendRegistrationConfirmed($registration);
                NotificationService::sendPaymentReceived($payment);
            });

            return $outcome;
        }, 5);
    }

    /**
     * Determine if a registration is eligible for online payment.
     */
    public static function isEligibleForPayment(Registration $registration): bool
    {
        if ($registration->total_cents <= 0) {
            return false;
        }

        if (in_array($registration->status, [RegistrationStatus::Cancelled, RegistrationStatus::Rejected, RegistrationStatus::Completed], true)) {
            return false;
        }

        if ($registration->resolution_required || $registration->payments()->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Refunded])->exists()) {
            return false;
        }

        // Company sponsored registrations requiring approval cannot checkout before approval
        if ($registration->sponsorship === 'company' && $registration->status === RegistrationStatus::AwaitingApproval) {
            return false;
        }

        if ($registration->requiresCompanyApproval()) {
            return $registration->isAwaitingPayment() && $registration->companyInvoice?->status === 'issued';
        }

        return true;
    }

    /**
     * Safely initiate a payment checkout attempt with concurrency protection.
     */
    public static function initiatePayment(Registration $registration, string $ipAddress, ?User $initiator = null): PaymentAttempt
    {
        $provider = self::checkoutProvider($registration);
        self::assertCheckoutAvailable($provider);

        if ($provider === 'stripe') {
            return app(StripeCheckoutService::class)->initiate($registration, $ipAddress);
        }

        return self::executeInitiatePayment($registration, $ipAddress, $initiator);
    }

    public static function initiateCheckout(Registration $registration, string $ipAddress, ?User $initiator = null): PaymentAttempt
    {
        $provider = self::checkoutProvider($registration);
        self::assertCheckoutAvailable($provider);

        if ($provider === 'stripe') {
            return app(StripeCheckoutService::class)->initiate($registration, $ipAddress);
        }

        $attempt = self::executeInitiatePayment($registration, $ipAddress, $initiator);

        if (! empty($attempt->bill_url)) {
            return $attempt;
        }

        return self::createGatewayBill($attempt);
    }

    protected static function executeInitiatePayment(Registration $registration, string $ipAddress, ?User $initiator = null): PaymentAttempt
    {
        $registration->loadMissing(['session.training', 'user', 'registrationParticipants.participant', 'company']);

        if (! self::isEligibleForPayment($registration)) {
            throw new PaymentException('This registration is not eligible for online payment.');
        }

        // Concurrency lock on session and reservation validity
        return DB::transaction(function () use ($registration, $ipAddress) {
            /** @var TrainingSession $session */
            $session = TrainingSession::where('id', $registration->training_session_id)->lockForUpdate()->firstOrFail();
            $registration = Registration::with(['session.training', 'user', 'registrationParticipants.participant', 'company'])
                ->whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if (! self::isEligibleForPayment($registration)) {
                throw new PaymentException('This registration is not eligible for online payment.');
            }

            // Check reservation expiration
            if ($registration->reservation_expires_at !== null && $registration->reservation_expires_at->isPast()) {
                // Attempt to reacquire capacity if available
                $available = $session->availableSeats();
                if ($available < $registration->seat_count) {
                    throw new PaymentException('Your seat reservation has expired, and the training session is now fully booked.');
                }

                // Extend hold by configured window
                $extendMinutes = (int) config('training.seat_hold_duration_minutes', 15);
                $newExpiry = now()->addMinutes($extendMinutes);

                $registration->update(['reservation_expires_at' => $newExpiry]);

                SeatReservation::updateOrCreate(
                    ['registration_id' => $registration->id],
                    [
                        'training_session_id' => $session->id,
                        'seat_count' => $registration->seat_count,
                        'status' => ReservationStatus::Held,
                        'expires_at' => $newExpiry,
                    ]
                );
            }

            // Idempotency: Check if an active, non-expired attempt with bill URL already exists
            $existingAttempt = PaymentAttempt::where('registration_id', $registration->id)
                ->whereIn('status', [PaymentAttemptStatus::Initiated, PaymentAttemptStatus::Pending])
                ->where('expires_at', '>', now())
                ->whereNotNull('bill_url')
                ->latest()
                ->first();

            if ($existingAttempt !== null) {
                return $existingAttempt;
            }

            // Find or create pending parent Payment record
            $payment = Payment::firstOrCreate(
                [
                    'registration_id' => $registration->id,
                    'status' => PaymentStatus::Pending,
                ],
                [
                    'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
                    'provider' => config('payment.default', 'billplz'),
                    'amount_cents' => $registration->total_cents,
                    'currency' => $registration->currency ?? 'MYR',
                    'environment' => config('payment.mode', 'sandbox'),
                ]
            );

            // Create initial attempt record
            $attemptReference = 'ATT-'.Str::upper((string) Str::ulid());
            $provider = config('payment.default', 'billplz');
            $environment = config('payment.mode', 'sandbox');

            $attempt = PaymentAttempt::create([
                'registration_id' => $registration->id,
                'payment_id' => $payment->id,
                'reference' => $attemptReference,
                'provider' => $provider,
                'amount_cents' => $registration->total_cents,
                'currency' => $registration->currency ?? 'MYR',
                'status' => PaymentAttemptStatus::Initiated,
                'environment' => $environment,
                'ip_address' => $ipAddress,
                'expires_at' => $registration->reservation_expires_at ?? now()->addMinutes(30),
            ]);

            // Release the lock before calling external HTTP gateway
            return $attempt;
        }, 5);
    }

    /**
     * Execute the external bill creation with provider and attach bill URL.
     */
    public static function createGatewayBill(PaymentAttempt $attempt): PaymentAttempt
    {
        self::assertCheckoutAvailable($attempt->provider);

        if ($attempt->provider === 'stripe') {
            return $attempt->checkout_session_id ? $attempt : app(StripeCheckoutService::class)->initiate($attempt->registration, $attempt->ip_address ?? '127.0.0.1');
        }
        $attempt->loadMissing(['registration.session.training', 'registration.user', 'registration.registrationParticipants.participant']);
        $registration = $attempt->registration;

        $gateway = PaymentGatewayManager::gateway($attempt->provider);

        // Resolve primary contact
        $customerEmail = $registration->user?->email
            ?? $registration->registrationParticipants->first()?->participant?->email;

        $customerName = $registration->registrationParticipants->first()?->participant?->full_name
            ?? $registration->user?->name
            ?? 'Participant';

        $customerMobile = $registration->registrationParticipants->first()?->participant?->phone;

        $trainingTitle = $registration->session?->training?->title ?? 'Training programme';

        $billRequest = new BillCreationRequest(
            email: $customerEmail,
            name: $customerName,
            amountCents: $attempt->amount_cents,
            callbackUrl: route('payments.billplz.callback'),
            description: 'Training Registration: '.mb_substr($trainingTitle, 0, 160),
            mobile: $customerMobile,
            redirectUrl: route('payments.return', ['reference' => $registration->reference]),
            reference1Label: 'Registration Ref',
            reference1: $registration->reference,
            reference2Label: 'Attempt Ref',
            reference2: $attempt->reference
        );

        $result = $gateway->createBill($billRequest);

        if (! $result->successful || empty($result->url)) {
            $attempt->update([
                'status' => PaymentAttemptStatus::Failed,
                'error_message' => $result->errorMessage ?? 'Payment provider rejected bill creation.',
            ]);

            throw new PaymentException($result->errorMessage ?? 'Unable to generate payment checkout. Please try again.');
        }

        $attempt->update([
            'bill_id' => $result->billId,
            'bill_url' => $result->url,
            'status' => PaymentAttemptStatus::Pending,
        ]);

        if ($attempt->payment_id) {
            Payment::where('id', $attempt->payment_id)->update([
                'provider_bill_id' => $result->billId,
                'bill_url' => $result->url,
            ]);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'event' => 'payment.bill_created',
            'subject_type' => PaymentAttempt::class,
            'subject_id' => $attempt->id,
            'metadata' => [
                'registration_reference' => $registration->reference,
                'bill_id' => $result->billId,
                'amount_cents' => $attempt->amount_cents,
                'provider' => $attempt->provider,
            ],
        ]);

        return $attempt;
    }
}
