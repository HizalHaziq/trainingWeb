@php
    /** @var \App\Models\Registration $record */
    $record = $record ?? $getRecord();
    $user = auth()->user();
    $canManage = $user?->can('update', $record) ?? false;
    $canViewPayments = $user?->can('payments.view') ?? false;
    $isPendingDecision = in_array($record->status, [\App\Enums\RegistrationStatus::Pending, \App\Enums\RegistrationStatus::AwaitingApproval], true);
    $companyIncomplete = $record->company !== null && ! $record->company->isVerified();
    $session = $record->session;
    $sessionIneligible = $session === null
        || ! in_array($session->status, [\App\Enums\SessionStatus::Open, \App\Enums\SessionStatus::Scheduled, \App\Enums\SessionStatus::Closed], true)
        || ! $session->starts_at->isFuture();

    $paymentUrl = '#payment-information';
    if ($canViewPayments) {
        $paymentUrl = $record->latestPayment
            ? \App\Filament\Resources\Payments\PaymentResource::getUrl('view', ['record' => $record->latestPayment])
            : \App\Filament\Resources\Payments\PaymentResource::getUrl('index', ['tableSearch' => $record->reference]);
    }

    $companyReviewUrl = null;
    if ($record->company !== null) {
        if ($user?->can('update', $record->company) ?? false) {
            $companyReviewUrl = \App\Filament\Resources\Companies\CompanyResource::getUrl('edit', ['record' => $record->company_id]);
        } elseif ($user?->can('viewAny', \App\Models\Company::class) ?? false) {
            $companyReviewUrl = \App\Filament\Resources\Companies\CompanyResource::getUrl('index', ['tableSearch' => $record->company->name]);
        }
    }
@endphp

<div class="space-y-4">
    @if ($isPendingDecision && $canManage)
        <div class="rounded-lg border border-[var(--color-rule)] bg-[var(--color-paper)] p-4 text-sm text-[var(--color-ink)] space-y-1.5">
            <p class="font-semibold">Before confirming your decision</p>
            <p class="text-[var(--color-muted)]">
                Approving this registration may confirm the booking immediately (for complimentary sessions or settled payments) or move it to <strong>Awaiting Payment</strong>, depending on the applicable payment rules and verified seat capacity. Rejecting releases any held seats immediately and requires a reason.
            </p>
            @if ($companyIncomplete)
                <p id="approval-blocked-company-reason" class="font-medium text-amber-800 dark:text-amber-300 pt-1">
                    Approval is unavailable while {{ $record->companyDisplayName() }} is "{{ $record->company->resolvedVerificationStatus()->label() }}". Verify the organization in Companies first; registration approval never verifies a company automatically.
                </p>
            @elseif ($sessionIneligible)
                <p id="approval-blocked-session-reason" class="font-medium text-amber-800 dark:text-amber-300 pt-1">
                    Approval is unavailable because this training session is no longer open for future booking approval.
                </p>
            @endif
        </div>
    @elseif (! $isPendingDecision)
        <p class="text-sm text-[var(--color-muted)]">
            This registration is currently <strong>{{ $record->statusLabel() }}</strong>. Primary approval decisions apply only while a booking is awaiting staff review.
        </p>
    @else
        <p class="text-sm text-[var(--color-muted)]">
            You have read-only access to this registration. Authorized registration staff can approve or reject pending bookings.
        </p>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        @if ($isPendingDecision && $canManage)
            @if ($companyIncomplete || $sessionIneligible)
                <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    aria-describedby="{{ $companyIncomplete ? 'approval-blocked-company-reason' : 'approval-blocked-session-reason' }}"
                    class="fi-btn inline-flex items-center justify-center gap-2 rounded-md bg-gray-200 dark:bg-gray-800 px-4 py-2 text-sm font-semibold text-gray-500 dark:text-gray-400 cursor-not-allowed min-h-[44px]"
                >
                    <span>Approve Registration</span>
                </button>
            @else
                {{ $this->approveAction }}
            @endif

            {{ $this->rejectAction }}
        @endif

        @if ($companyIncomplete && $companyReviewUrl)
            <a
                href="{{ $companyReviewUrl }}"
                class="ops-action-btn ops-action-secondary"
            >
                <span>View Company Verification</span>
            </a>
        @endif

        <a
            href="{{ $paymentUrl }}"
            class="ops-action-btn ops-action-secondary"
        >
            <span>View Payment Status</span>
        </a>

        <a
            href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('index') }}"
            class="ops-action-btn ops-action-secondary"
        >
            <span>Return to Registrations</span>
        </a>
    </div>
</div>
