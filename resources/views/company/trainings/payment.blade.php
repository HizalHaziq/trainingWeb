<x-company-layout title="Booking payment details" :coordinator="$coordinator" :company="$company">
    @php
        $session = $registration->session;
        $training = $session?->training;
        $payment = $registration->latestPayment;
        $billedSeatCount = $invoice?->quantity ?? max($registration->seat_count, $registration->registrationParticipants->count());
        $withdrawnCount = $registration->registrationParticipants->whereNotNull('withdrawn_at')->count();
        $unitFeeCents = $invoice?->unit_cents
            ?? $registration->registrationParticipants->first()?->fee_cents
            ?? ($billedSeatCount > 0 ? intdiv((int) $registration->total_cents, (int) $billedSeatCount) : 0);
        $statusBadgeClasses = match ($registration->status->value) {
            'confirmed', 'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'awaiting_payment' => 'bg-amber-50 text-amber-900 border-amber-200',
            'rejected', 'cancelled' => 'bg-rose-50 text-rose-900 border-rose-200',
            default => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    @endphp

    <div class="max-w-3xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <a href="{{ route('company.registrations.upcoming') }}" class="font-semibold text-[#865000] hover:underline">&larr; Back to company trainings</a>
            <a href="{{ route('company.registrations.history') }}" class="text-slate-600 hover:text-slate-900 hover:underline">View training history</a>
            @if($coordinator->canApproveBookings() && \App\Models\Registration::supportsCompanyApproval())
                <a href="{{ route('company.registrations.approvals') }}" class="font-semibold underline">Pending approvals</a>
            @endif
        </div>

        <section class="rounded-xl border border-slate-200 border-t-[3px] border-t-[#fdb61a] bg-white p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-[#1f2328]">{{ $training?->title ?? 'Training Session' }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        <span class="font-mono font-semibold text-slate-800">{{ $registration->reference }}</span>
                        &middot; {{ $registration->seat_count }} participant(s)
                        @if($session?->starts_at)
                            &middot; {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT
                        @endif
                    </p>
                </div>
                <span class="inline-flex self-start rounded-full border px-3 py-1 text-xs font-semibold {{ $statusBadgeClasses }}">
                    {{ str($registration->status->value)->replace('_', ' ')->title() }}
                </span>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Booking total</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums text-[#1f2328]">{{ $registration->totalFeeLabel() }}</dd>
                    @if($registration->total_cents > 0 && $billedSeatCount > 1)
                        <dd class="text-xs text-slate-500 tabular-nums">
                            {{ $billedSeatCount }} &times; RM {{ number_format($unitFeeCents / 100, 2) }} stored cohort rate
                            @if($withdrawnCount > 0)
                                ({{ $registration->seat_count }} active, {{ $withdrawnCount }} withdrawn)
                            @endif
                        </dd>
                    @endif
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Booking status</dt>
                    <dd class="mt-0.5 font-semibold text-[#1f2328]">{{ str($registration->status->value)->replace('_', ' ')->title() }}</dd>
                    <dd class="text-xs text-slate-500">Sponsor: {{ $company->name }}</dd>
                </div>
                @if($payment)
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">Payment record</dt>
                        <dd class="mt-0.5 font-semibold text-[#1f2328]">{{ ucfirst($payment->status->value) }}{{ $payment->isSandbox() ? ' (test record)' : '' }}</dd>
                        <dd class="text-xs font-mono text-slate-500">{{ $payment->reference }}</dd>
                    </div>
                    @if($payment->receipt)
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">Receipt reference</dt>
                            <dd class="mt-0.5 font-mono font-semibold text-emerald-800">{{ $payment->receipt->number }}</dd>
                            <dd class="text-xs text-slate-500">Verified settlement recorded</dd>
                        </div>
                    @endif
                @endif
            </dl>

            @if($invoice && $mayPay)
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <a href="{{ route('company.registrations.invoice', $registration->reference) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-[#1f2328] hover:bg-slate-50">Download invoice {{ $invoice->number }}</a>
                    @if($payment?->receipt)
                        <a href="{{ route('company.registrations.receipt', $registration->reference) }}" class="inline-flex min-h-11 items-center rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 font-semibold text-emerald-900 hover:bg-emerald-100">Download receipt</a>
                    @endif
                </div>
            @endif

            @if($registration->isConfirmed() && $session?->starts_at?->isFuture() && $coordinator->role->canRegisterTraining() && \App\Models\RegistrationParticipant::supportsWithdrawal())
                <section aria-labelledby="withdrawal-title" class="space-y-3 border-t border-slate-200 pt-4">
                    <h3 id="withdrawal-title" class="font-semibold">Participant withdrawals</h3>
                    <p class="text-sm">Staff can release a seat after reviewing your request. Finance handles refunds separately.</p>
                    @foreach($registration->registrationParticipants as $attendee)
                        <div class="space-y-2 border-b border-slate-200 pb-3 text-sm">
                            <p class="font-semibold">{{ $attendee->participant?->full_name }}</p>
                            @if($attendee->withdrawn_at)
                                <p>Withdrawn · Seat released</p>
                            @elseif($attendee->withdrawal_requested_at && !$attendee->withdrawal_declined_at)
                                <p>Awaiting staff review</p>
                            @else
                                @if($attendee->withdrawal_declined_at)<p>Previous request declined</p>@endif
                                <details>
                                    <summary class="min-h-11 cursor-pointer py-2 underline">Request withdrawal</summary>
                                    <form method="POST" action="{{ route('company.registrations.withdrawal', [$registration->reference, $attendee]) }}" class="space-y-2">
                                        @csrf
                                        <label for="withdrawal-{{ $attendee->id }}" class="block font-semibold">Reason for withdrawal</label>
                                        <textarea id="withdrawal-{{ $attendee->id }}" name="withdrawal_reason" maxlength="500" rows="2" required class="w-full rounded border border-slate-400 p-2 dark:bg-slate-900"></textarea>
                                        @error('withdrawal_reason') <p role="alert">{{ $message }}</p> @enderror
                                        <button class="min-h-11 rounded-lg border border-current px-4 font-semibold">Send request</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif

            @if($registration->requiresResolution())
                <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                    <p class="font-semibold">Finance reconciliation in progress</p>
                    <p class="mt-1">MIROS Finance is reviewing this booking. Wait for instructions before making another payment.</p>
                </div>
            @elseif(in_array($registration->status->value, ['rejected', 'cancelled']))
                <div role="status" class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-950">
                    <p class="font-semibold">Booking closed</p>
                    <p class="mt-1">This booking is closed. Contact MIROS with your booking reference if funds were transferred.</p>
                </div>
            @elseif($registration->status->value === 'awaiting_approval')
                <div role="status" class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
                    @if($registration->requiresCompanyApproval())
                        <p class="font-semibold">Awaiting company approval</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach($registration->registrationParticipants as $attendee)
                                <li>{{ $attendee->participant?->full_name }}</li>
                            @endforeach
                        </ul>
                        @if($registration->reservation_expires_at?->isFuture() && $coordinator->canApproveBooking($registration))
                            <form method="POST" action="{{ route('company.registrations.decision', $registration->reference) }}" class="mt-4 space-y-3">
                                @csrf
                                <label for="company-decision-reason" class="block font-semibold">Reason (required when rejecting)</label>
                                <textarea id="company-decision-reason" name="reason" maxlength="500" rows="3" class="w-full rounded-lg border border-slate-400 bg-white p-2 dark:bg-slate-900">{{ old('reason') }}</textarea>
                                @error('reason') <p role="alert">{{ $message }}</p> @enderror
                                <div class="flex flex-wrap gap-3">
                                    <button name="decision" value="approve" class="min-h-11 rounded-lg bg-[#fdb61a] px-4 font-semibold text-[#101010]">Approve booking</button>
                                    <button name="decision" value="reject" class="min-h-11 rounded-lg border border-current px-4 font-semibold">Reject booking</button>
                                </div>
                            </form>
                        @endif
                    @else
                        <p class="font-semibold">Pending MIROS registration review</p>
                        <p class="mt-1">Your company training registration is awaiting MIROS approval. Wait for approval before arranging payment.</p>
                    @endif
                </div>
            @elseif($registration->total_cents === 0)
                <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
                    <p class="font-semibold">Fee-exempt session</p>
                    <p class="mt-1">No payment is required for this booking.</p>
                </div>
            @elseif($registration->status->value === 'awaiting_payment')
                <div class="rounded-lg border border-amber-300 bg-amber-50/70 p-4 text-sm text-slate-900 space-y-3">
                    <div>
                        <p class="font-semibold text-amber-950">Approved for corporate settlement</p>
                        @if($registration->requiresCompanyApproval())
                            <p class="mt-1">Your company approved this booking. A billing contact can pay the invoice through Stripe test checkout when available.</p>
                        @else
                            <p class="mt-1">MIROS has approved this booking for payment. Contact MIROS Finance using your booking reference.</p>
                        @endif
                    </div>
                    @if($registration->reservation_expires_at)
                        <p class="text-xs font-semibold text-amber-900 tabular-nums">
                            Seat hold deadline: {{ $registration->reservation_expires_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT.
                        </p>
                    @endif
                    @if($checkoutAvailable)
                        <form method="POST" action="{{ route('company.registrations.checkout', $registration->reference) }}" class="pt-1">
                            @csrf
                            <button type="submit" class="inline-flex min-h-[42px] items-center rounded-lg bg-[#fdb61a] hover:bg-[#e5a210] px-4 py-2 text-sm font-bold text-[#101010]">
                                Open Stripe test checkout
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 text-sm text-emerald-950">
                    <p class="font-semibold">Booking confirmed</p>
                    <p class="mt-1">Quote this reference when contacting MIROS Finance about settlement or documentation.</p>
                </div>
            @endif
        </section>
    </div>
</x-company-layout>
