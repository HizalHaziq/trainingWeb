<x-company-layout title="Training History" :coordinator="$coordinator" :company="$company">
    <div class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <p class="text-sm text-slate-600">Multi-year record of all MIROS training cohorts sponsored by <strong>{{ $company->name }}</strong>. Previous years' bookings, payments, and certificates are preserved permanently.</p>
        <form method="GET" action="{{ route('company.registrations.history') }}" class="flex flex-wrap gap-2 shrink-0">
            <select name="year" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]" aria-label="Filter by year">
                <option value="">All years</option>
                @foreach($years as $y)
                    <option value="{{ $y }}" @selected((string) $selectedYear === (string) $y)>{{ $y }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="awaiting_approval" @selected($selectedStatus === 'awaiting_approval')>Awaiting Approval</option>
                <option value="awaiting_payment" @selected($selectedStatus === 'awaiting_payment')>Awaiting Payment</option>
                <option value="confirmed" @selected($selectedStatus === 'confirmed')>Confirmed</option>
                <option value="completed" @selected($selectedStatus === 'completed')>Completed</option>
                <option value="cancelled" @selected($selectedStatus === 'cancelled')>Cancelled</option>
                <option value="rejected" @selected($selectedStatus === 'rejected')>Rejected</option>
            </select>
            <button type="submit" class="rounded-lg bg-[#141618] px-4 py-2 text-sm font-semibold text-white min-h-[42px]">Apply</button>
        </form>
    </div>

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        @if($registrations->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">No training history records match your selected filter.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 px-4">Year &amp; Reference</th>
                            <th scope="col" class="py-3 px-4">Training Programme</th>
                            <th scope="col" class="py-3 px-4">Participants</th>
                            <th scope="col" class="py-3 px-4">Payment</th>
                            <th scope="col" class="py-3 px-4">Status</th>
                            <th scope="col" class="py-3 px-4 text-right">Certificates</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($registrations as $reg)
                            @php
                                $issuedCount = $reg->registrationParticipants->filter(fn ($rp) => $rp->certificate !== null)->count();
                            @endphp
                            <tr>
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-[#1f2328] tabular-nums">{{ $reg->session?->starts_at?->format('Y') ?? $reg->submitted_at?->format('Y') }}</p>
                                    <p class="text-xs font-mono text-slate-500">{{ $reg->reference }}</p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-[#1f2328]">{{ $reg->session?->training?->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $reg->session?->starts_at?->timezone(config('training.display_timezone'))->format('d M Y') }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-700">
                                    <strong>{{ $reg->seat_count }}</strong> &middot; {{ $reg->registrationParticipants->map(fn ($rp) => $rp->participant?->full_name)->filter()->take(3)->implode(', ') }}@if($reg->seat_count > 3) +{{ $reg->seat_count - 3 }} more @endif
                                </td>
                                <td class="py-3.5 px-4 text-xs">
                                    <p class="font-semibold tabular-nums text-[#1f2328]">{{ $reg->totalFeeLabel() }}
                                        @if($coordinator->role->canRegisterTraining() || $coordinator->canApproveBookings() || $coordinator->canManageBookingBilling())
                                            <a class="block text-xs font-semibold underline" href="{{ route('company.registrations.payment', $reg->reference) }}">Booking details</a>
                                        @endif</p>
                                    <p class="text-slate-500">{{ $reg->latestPayment ? ucfirst($reg->latestPayment->status->value) : ($reg->total_cents === 0 ? 'No fee' : 'Awaiting payment record') }}</p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ str($reg->status->value)->replace('_', ' ')->title() }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right text-xs">
                                    @if($issuedCount > 0)
                                        <a href="{{ route('company.certificates.index') }}" class="font-semibold text-emerald-700 hover:underline">{{ $issuedCount }} issued</a>
                                    @else
                                        <span class="text-slate-400">None yet</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">{{ $registrations->links() }}</div>
        @endif
    </div>
</x-company-layout>
