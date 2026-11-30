<?php

namespace App\Http\Controllers;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Receipt;
use App\Models\Registration;
use App\Services\Payment\PaymentGatewayManager;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentCheckoutController extends Controller
{
    /**
     * Display the secure customer-facing payment checkout page.
     */
    public function show(Request $request, string $reference): View|RedirectResponse
    {
        $registration = Registration::with([
            'session.training',
            'session.venue',
            'company',
            'payments',
            'paymentAttempts',
            'registrationParticipants.participant',
            'receipt',
        ])->where('reference', $reference)->first();

        // Privacy authorization check
        if (! $registration || ! $this->isAuthorized($request, $registration)) {
            return redirect()->route('registration.status')->with('error', 'Open the payment page from your booking confirmation or contact the Training Secretariat for help.');
        }
        if ($registration->requiresCompanyApproval()) {
            return redirect()->route('company.registrations.payment', $reference);
        }
        if ($request->hasValidSignature()) {
            $request->session()->put('registration_confirmed_'.$reference, true);
        }

        $isEligible = PaymentService::isEligibleForPayment($registration);
        $provider = PaymentService::checkoutProvider($registration);
        $latestPayment = $registration->latestPayment;
        $activeAttempt = $registration->paymentAttempts()
            ->whereIn('status', [PaymentAttemptStatus::Initiated, PaymentAttemptStatus::Pending])
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        return view('public.payment-checkout', [
            'registration' => $registration,
            'session' => $registration->session,
            'training' => $registration->session?->training,
            'isEligible' => $isEligible,
            'checkoutAvailable' => PaymentService::isCheckoutAvailable($provider),
            'latestPayment' => $latestPayment,
            'activeAttempt' => $activeAttempt,
            'isSandbox' => config('payment.mode') === 'sandbox',
            'isStripe' => $isEligible ? $provider === 'stripe' : $latestPayment?->provider === 'stripe',
        ]);
    }

    /**
     * Initiate online payment and redirect to hosted gateway checkout.
     */
    public function initiate(Request $request, string $reference): RedirectResponse
    {
        $registration = Registration::with(['session.training', 'user'])->where('reference', $reference)->first();

        if (! $registration || ! $this->isAuthorized($request, $registration)) {
            return redirect()->route('registration.status')->with('error', 'Unauthorized access.');
        }

        if ($registration->requiresCompanyApproval()) {
            return redirect()->route('company.registrations.payment', $reference);
        }

        $throttleKey = 'payment_initiate:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->with('error', "Too many payment requests. Please wait {$seconds} seconds before trying again.");
        }
        RateLimiter::hit($throttleKey, 60);

        try {
            $attempt = PaymentService::initiateCheckout($registration, $request->ip(), auth()->user());

            if (empty($attempt->bill_url)) {
                return back()->with('error', 'Unable to retrieve checkout link from payment provider.');
            }

            // Redirect to provider hosted payment page
            return redirect()->away($attempt->bill_url);
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'An unexpected error occurred while initiating payment. Please try again.');
        }
    }

    /**
     * Handle browser return redirect from payment gateway.
     */
    public function handleReturn(Request $request, string $reference): View|RedirectResponse
    {
        $registration = Registration::with(['session.training', 'latestPayment.receipt'])->where('reference', $reference)->first();

        if (! $registration || ! $this->isAuthorized($request, $registration)) {
            return redirect()->route('registration.status');
        }

        if ($registration->latestPayment?->provider === 'stripe' || config('payment.default') === 'stripe') {
            return $this->stripeStatus($request, $registration);
        }

        $gateway = PaymentGatewayManager::gateway();

        // Verify redirect parameters if signed by Billplz
        $isSignatureValid = $gateway->verifyRedirectSignature($request);

        // If webhook has already settled payment and confirmed registration:
        if ($registration->isConfirmed()) {
            if (! $this->isAuthorized($request, $registration)) {
                return redirect()->route('registration.status');
            }
            if ($this->isCustomerAuthorized($request, $registration)) {
                $request->session()->put('registration_confirmed_'.$reference, true);
            }

            return redirect()->route('trainings.registration-confirmation', ['reference' => $reference])
                ->with('status', 'Payment completed successfully. Your seat is confirmed.');
        }

        return view('public.payment-return', [
            'registration' => $registration,
            'training' => $registration->session?->training,
            'signatureValid' => $isSignatureValid,
            'isSettled' => $registration->isConfirmed(),
            'isPending' => $registration->isAwaitingPayment() || $registration->isPending(),
        ]);
    }

    public function cancel(Request $request, string $reference): View|RedirectResponse
    {
        $registration = Registration::with(['session.training', 'latestPayment.receipt'])->where('reference', $reference)->first();

        return $this->stripeStatus($request, $registration, true);
    }

    protected function stripeStatus(Request $request, ?Registration $registration, bool $cancelled = false): View|RedirectResponse
    {
        if (! $registration || ! $this->isAuthorized($request, $registration)) {
            return redirect()->route('registration.status')->with('error', 'Open the payment page from your booking confirmation or contact the Training Secretariat for help.');
        }
        if ($request->hasValidSignature()) {
            $request->session()->put('registration_confirmed_'.$registration->reference, true);
        }
        $payment = $registration->latestPayment;
        $state = match (true) {
            $registration->resolution_required => 'review',
            $payment?->provider === 'stripe' && in_array($payment->status, [PaymentStatus::Succeeded, PaymentStatus::Refunded], true) && $registration->isConfirmed() => 'successful',
            $registration->reservation_expires_at?->isPast() === true || str_contains((string) $registration->cancellation_reason, 'hold expired') => 'seat_expired',
            $payment?->status === PaymentStatus::Failed => 'failed',
            $cancelled || $payment?->status === PaymentStatus::Cancelled => 'cancelled',
            default => 'processing',
        };

        return view('public.stripe-payment-status', ['registration' => $registration, 'payment' => $payment, 'state' => $state]);
    }

    /**
     * Download authorized payment receipt PDF.
     */
    public function downloadReceipt(Request $request, string $number): StreamedResponse|RedirectResponse
    {
        $receipt = Receipt::with(['payment.registration.user'])->where('number', $number)->firstOrFail();
        $registration = $receipt->payment?->registration;

        $staff = auth('web')->user()?->can('payments.view');
        if ($registration?->requiresCompanyApproval() && ! $staff) {
            abort(404);
        }
        if (! $registration || (! $this->isCustomerAuthorized($request, $registration) && ! $staff)) {
            return redirect()->route('registration.status')->with('error', 'Unauthorized access to receipt.');
        }

        ReceiptService::getStoragePath($receipt);
        abort_unless(Storage::disk('local')->exists($receipt->file_path), 404);

        return Storage::disk('local')->download(
            $receipt->file_path,
            "Receipt-{$receipt->number}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    protected function isAuthorized(Request $request, Registration $registration): bool
    {
        return $this->isCustomerAuthorized($request, $registration) || (auth('web')->user()?->can('registrations.view') ?? false);
    }

    protected function isCustomerAuthorized(Request $request, Registration $registration): bool
    {
        $individual = auth('individual')->user();

        return $request->session()->get('registration_confirmed_'.$registration->reference) === true
            || (auth('web')->check() && auth('web')->id() === $registration->user_id)
            || ($registration->sponsorship === 'self' && $individual?->hasIndividualAccess() && $individual->id === $registration->user_id)
            || ($request->hasValidSignature())
            || (session('verified_status_email') !== null && session('verified_status_email') === $registration->user?->email);
    }
}
