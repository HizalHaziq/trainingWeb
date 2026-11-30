<?php

namespace App\Services\Payment;

use App\DTOs\Payment\BillCreationRequest;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\SessionStatus;
use App\Exceptions\PaymentException;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\Registration;
use App\Models\SeatReservation;
use App\Models\TrainingSession;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class StripeCheckoutService
{
    public function __construct(public StripeGateway $gateway) {}

    public function initiate(Registration $registration, string $ipAddress): PaymentAttempt
    {
        $this->gateway->assertConfigured();
        try {
            return Cache::lock('stripe-checkout:'.$registration->id, 180)->block(5, function () use ($registration, $ipAddress): PaymentAttempt {
                $attempt = $this->prepare($registration, $ipAddress);
                if ($attempt->checkout_session_id && $attempt->provider_expires_at?->isFuture()) {
                    return $attempt;
                }
                if ($attempt->checkout_session_id) {
                    $this->expire($attempt);
                    throw new PaymentException('This checkout has expired. Refresh your payment page before trying again.');
                }
                $registration = $attempt->registration->load(['session.training', 'registrationParticipants']);
                $snapshot = $attempt->payment->metadata['stripe_checkout_request'];
                $result = $this->gateway->createBill(new BillCreationRequest(
                    email: '', name: '', amountCents: $attempt->amount_cents, callbackUrl: '',
                    description: $snapshot['description'],
                    redirectUrl: $snapshot['success_url'],
                    reference1: $registration->reference, reference2: $attempt->reference,
                    currency: $attempt->currency, quantity: $snapshot['quantity'],
                    paymentReference: $attempt->payment->reference,
                    cancelUrl: $snapshot['cancel_url'],
                    providerExpiresAt: $attempt->provider_expires_at->timestamp,
                    collectBillingAddress: $snapshot['collect_billing_address'] ?? false,
                ));
                if (! $result->successful) {
                    $attempt->update(['error_message' => $result->errorMessage,
                        'status' => ($result->rawResponse['definitive_failure'] ?? false) ? PaymentAttemptStatus::Failed : PaymentAttemptStatus::Initiated]);
                    if ($result->rawResponse['definitive_failure'] ?? false) {
                        $attempt->payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => $result->errorMessage]);
                    }
                    throw new PaymentException($result->errorMessage ?? 'Stripe checkout could not be created.');
                }
                DB::transaction(function () use ($attempt, $result): void {
                    $attempt->update([
                        'checkout_session_id' => $result->checkoutSessionId,
                        'payment_intent_id' => $result->paymentIntentId,
                        'bill_url' => $result->url, 'status' => PaymentAttemptStatus::Pending, 'error_message' => null,
                        'provider_expires_at' => Carbon::createFromTimestampUTC($result->rawResponse['expires_at']),
                    ]);
                    $attempt->payment->update([
                        'checkout_session_id' => $result->checkoutSessionId,
                        'bill_url' => $result->url,
                        'provider_created_at' => Carbon::createFromTimestampUTC($result->rawResponse['created']),
                    ]);
                    AuditLog::create(['event' => 'payment.stripe_checkout_created', 'subject_type' => PaymentAttempt::class,
                        'subject_id' => $attempt->id, 'metadata' => ['checkout_session_id' => $result->checkoutSessionId, 'environment' => 'test']]);
                });

                return $attempt->fresh();
            });
        } catch (LockTimeoutException) {
            throw new PaymentException('Checkout is already being prepared. Please wait and refresh before retrying.');
        }
    }

    protected function prepare(Registration $registration, string $ipAddress): PaymentAttempt
    {
        return DB::transaction(function () use ($registration, $ipAddress): PaymentAttempt {
            $session = TrainingSession::whereKey($registration->training_session_id)->lockForUpdate()->firstOrFail();
            $registration = Registration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            if ($registration->requiresCompanyApproval() && (! config('payment.company_test_checkout') || config('payment.live_enabled'))) {
                throw new PaymentException(PaymentService::ONLINE_PAYMENT_UNAVAILABLE);
            }
            if (! PaymentService::isEligibleForPayment($registration) || $registration->resolution_required
                || $registration->payments()->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Refunded])->exists()) {
                throw new PaymentException('This registration is not eligible for another payment.');
            }
            if (! in_array($session->status, [SessionStatus::Open, SessionStatus::Scheduled], true) || $session->starts_at->isPast()) {
                throw new PaymentException('This training session is no longer available for checkout.');
            }
            if ($registration->currency !== 'MYR' || $registration->total_cents < 200
                || $registration->total_cents > config('payment.gateways.stripe.max_amount_cents')
                || $registration->registrationParticipants()->count() !== $registration->seat_count) {
                throw new PaymentException('The server-side MYR fee or participant count is invalid for Stripe checkout.');
            }
            $occupied = (int) $session->registrations()->whereKeyNot($registration->id)
                ->occupyingSeats()->lockForUpdate()->pluck('seat_count')->sum();
            if ($session->capacity - $occupied < $registration->seat_count) {
                throw new PaymentException('Your seat reservation has expired or capacity is unavailable. Please contact staff.');
            }
            if ($registration->reservation_expires_at?->isPast()) {
                $registration->update(['reservation_expires_at' => now()->addMinutes(config('training.seat_hold_duration_minutes', 15))]);
                SeatReservation::updateOrCreate(['registration_id' => $registration->id], [
                    'training_session_id' => $session->id, 'seat_count' => $registration->seat_count,
                    'status' => ReservationStatus::Held, 'expires_at' => $registration->reservation_expires_at,
                ]);
            }
            $existing = PaymentAttempt::where('registration_id', $registration->id)->where('provider', 'stripe')
                ->whereIn('status', [PaymentAttemptStatus::Initiated, PaymentAttemptStatus::Pending])->latest('id')->first();
            if ($existing) {
                $existing->update(['expires_at' => $registration->reservation_expires_at]);

                return $existing;
            }
            $payment = $registration->payments()->where('provider', 'stripe')->where('metadata->individual_checkout', true)
                ->where('status', PaymentStatus::Pending)->whereDoesntHave('attempts')->first() ?? Payment::create([
                    'registration_id' => $registration->id, 'provider' => 'stripe', 'environment' => 'test',
                    'amount_cents' => $registration->total_cents, 'currency' => $registration->currency,
                    'status' => PaymentStatus::Pending, 'payment_method' => 'card',
                ]);

            $attempt = PaymentAttempt::create([
                'registration_id' => $registration->id, 'payment_id' => $payment->id,
                'provider' => 'stripe', 'environment' => 'test', 'amount_cents' => $registration->total_cents,
                'currency' => $registration->currency, 'status' => PaymentAttemptStatus::Initiated,
                'expires_at' => $registration->reservation_expires_at, 'ip_address' => $ipAddress,
                'provider_expires_at' => now()->addMinutes((int) config('payment.gateways.stripe.checkout_minutes', 31)),
            ]);
            $payment->update(['metadata' => array_merge($payment->metadata ?? [], ['stripe_checkout_request' => [
                'description' => $session->training->title, 'quantity' => $registration->seat_count,
                'collect_billing_address' => true,
                'success_url' => URL::temporarySignedRoute('payments.return', now()->addHours(24), ['reference' => $registration->reference]),
                'cancel_url' => URL::temporarySignedRoute('payments.cancel', now()->addHours(24), ['reference' => $registration->reference]),
            ]])]);

            return $attempt;
        }, 5);
    }

    public function expire(PaymentAttempt $attempt): void
    {
        $session = $this->gateway->checkout($attempt->checkout_session_id);
        if (($session['payment_status'] ?? null) === 'paid') {
            app(StripePaymentService::class)->apply($attempt, $session);

            return;
        }
        if (($session['status'] ?? null) === 'open') {
            $this->gateway->expireCheckout($attempt->checkout_session_id);
        }
        $attempt->update(['status' => PaymentAttemptStatus::Expired, 'error_message' => 'Booking hold expired; hosted checkout was expired.']);
        $attempt->payment()->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Failed])
            ->update(['status' => PaymentStatus::Cancelled, 'failure_reason' => 'Stripe checkout expired.', 'provider_updated_at' => now()]);
    }

    public function expireStaleSessions(): int
    {
        $count = 0;
        foreach (PaymentAttempt::where('provider', 'stripe')->whereNotNull('checkout_session_id')
            ->whereIn('status', [PaymentAttemptStatus::Initiated, PaymentAttemptStatus::Pending])
            ->where(fn ($query) => $query->where('expires_at', '<=', now())->orWhere('provider_expires_at', '<=', now()))->cursor() as $attempt) {
            try {
                $this->expire($attempt);
                $count++;
            } catch (PaymentException) {
                $attempt->update(['error_message' => 'Checkout expiration needs retry. Any later payment will be checked for capacity.']);
            }
        }

        return $count;
    }
}
