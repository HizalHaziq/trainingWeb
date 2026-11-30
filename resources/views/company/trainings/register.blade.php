<x-company-layout title="Register Employees for Training" :coordinator="$coordinator" :company="$company">
    @if($openSessions->isEmpty())
        <div class="rounded-xl bg-white border border-slate-200 p-10 text-center text-sm text-slate-500">
            There are currently no open upcoming training sessions available for corporate registration.
        </div>
    @elseif($activeEmployees->isEmpty())
        <div class="rounded-xl bg-white border border-slate-200 p-10 text-center space-y-3">
            <p class="text-base font-semibold text-[#1f2328]">Your active employee roster is empty</p>
            <p class="text-sm text-slate-600">Add employees to your company directory first so you can select them here.</p>
            <a href="{{ route('company.employees.create') }}" class="inline-flex items-center rounded-lg bg-[#fdb61a] px-4 py-2.5 text-sm font-bold text-[#101010]">Add Employee</a>
        </div>
    @else
        @php
            $reserved = (int) ($selectedSession->reserved_seats ?? 0);
            $availableSeats = max(0, $selectedSession->capacity - $reserved);
            $bookingLimit = \App\Services\CompanyPortalBookingService::participantLimit();
            $feeCents = $selectedSession->fee_cents ?? $selectedSession->training->promotional_fee_cents ?? $selectedSession->training->fee_cents;
        @endphp

        <div
            x-data="{
                filter: '',
                selected: @js(array_map('intval', (array) old('employee_ids', []))),
                feeCents: {{ (int) $feeCents }},
                availableSeats: {{ min($availableSeats, $bookingLimit) }},
                allEligibleIds: @js($activeEmployees->reject(fn ($e) => in_array($e->participant_id, $alreadyEnrolledParticipantIds, true))->pluck('id')->values()->all()),
                toggleAll() {
                    if (this.selected.length === Math.min(this.availableSeats, this.allEligibleIds.length)) {
                        this.selected = [];
                    } else {
                        this.selected = [...this.allEligibleIds].slice(0, this.availableSeats);
                    }
                },
                formattedTotal() {
                    const rm = (this.selected.length * this.feeCents) / 100;
                    return 'RM ' + rm.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }"
            class="space-y-6"
        >
            <!-- Session Selector -->
            <div class="rounded-xl bg-white border border-slate-200 p-5">
                <form method="GET" action="{{ route('company.trainings.register') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                    <div class="flex-1">
                        <label for="session-picker" class="block text-sm font-semibold text-[#1f2328] mb-1.5">1. Select Training Session</label>
                        <select id="session-picker" name="session" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm min-h-[44px]">
                            @foreach($openSessions as $s)
                                @php $rem = max(0, $s->capacity - (int) ($s->reserved_seats ?? 0)); @endphp
                                <option value="{{ $s->id }}" @selected($selectedSession && $selectedSession->id === $s->id)>
                                    {{ $s->training->title }} — {{ $s->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }} ({{ $rem }} seats left)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>

                <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-slate-600">
                    <div><strong class="text-[#1f2328] block">Schedule</strong>{{ $selectedSession->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }} – {{ $selectedSession->ends_at->timezone(config('training.display_timezone'))->format('d M Y') }}</div>
                    <div><strong class="text-[#1f2328] block">Remaining Capacity</strong>{{ $availableSeats }} of {{ $selectedSession->capacity }} seats available</div>
                    <div><strong class="text-[#1f2328] block">Fee per Employee</strong>{{ $feeCents === 0 ? 'Free' : 'RM '.number_format($feeCents / 100, 2) }}</div>
                </div>
            </div>

            <!-- Roster Multi-Select Booking Form -->
            <form method="POST" action="{{ route('company.trainings.register.submit') }}" class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 space-y-5">
                @csrf
                <input type="hidden" name="training_session_id" value="{{ $selectedSession->id }}">
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#1f2328]">2. Select Employees from Existing Roster</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Select up to {{ $bookingLimit }} active employees. Your company must approve the booking before payment.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="search" x-model="filter" placeholder="Filter roster..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs min-h-[38px]">
                        <button type="button" x-on:click="toggleAll()" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 min-h-[38px]">
                            Select up to limit / Clear
                        </button>
                    </div>
                </div>

                <div class="max-h-96 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100">
                    @foreach($activeEmployees as $emp)
                        @php
                            $alreadyIn = in_array($emp->participant_id, $alreadyEnrolledParticipantIds, true);
                            $searchBlob = strtolower($emp->displayName().' '.$emp->displayEmail().' '.($emp->department ?? '').' '.($emp->employee_code ?? ''));
                        @endphp
                        <label
                            x-show="filter === '' || @js($searchBlob).includes(filter.toLowerCase())"
                            @class([
                                'flex items-center justify-between gap-3 px-4 py-3 text-sm transition-colors',
                                'bg-slate-50 opacity-60 cursor-not-allowed' => $alreadyIn,
                                'hover:bg-amber-50/40 cursor-pointer' => ! $alreadyIn,
                            ])
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <input
                                    type="checkbox"
                                    name="employee_ids[]"
                                    value="{{ $emp->id }}"
                                    x-model.number="selected"
                                    @disabled($alreadyIn)
                                    class="rounded border-slate-300 h-4 w-4"
                                >
                                <div class="min-w-0">
                                    <p class="font-semibold text-[#1f2328] truncate">{{ $emp->displayName() }}</p>
                                    <p class="text-xs text-slate-500 truncate">{{ $emp->displayEmail() }} @if($emp->department) &middot; {{ $emp->department }} @endif</p>
                                </div>
                            </div>
                            @if($alreadyIn)
                                <span class="shrink-0 rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Already Registered</span>
                            @else
                                <span class="shrink-0 text-xs text-slate-500">{{ $emp->displayJobTitle() ?: 'Active' }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>

                <div>
                    <label for="booking-notes" class="block text-sm font-semibold text-[#1f2328] mb-1">Booking Notes for MIROS Coordinator (Optional)</label>
                    <textarea id="booking-notes" name="notes" rows="2" maxlength="1000" placeholder="e.g., Annual defensive driving cohort" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">{{ old('notes') }}</textarea>
                </div>

                <label class="flex items-start gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="terms_accepted" value="1" required class="mt-0.5 rounded border-slate-300 h-4 w-4">
                    <span>I confirm that <strong>{{ $company->name }}</strong> authorizes this corporate training registration and accepts MIROS training registration terms.</span>
                </label>

                <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-sm">
                        <span class="text-slate-600">Selected:</span>
                        <strong class="text-[#1f2328] tabular-nums" x-text="selected.length + ' employee(s)'">0 employee(s)</strong>
                        <span class="text-slate-400 mx-1">&middot;</span>
                        <span class="text-slate-600">Estimated Total:</span>
                        <strong class="text-[#1f2328] tabular-nums" x-text="formattedTotal()">RM 0.00</strong>
                        <p x-show="selected.length > availableSeats" class="text-xs font-semibold text-red-700 mt-1">Select no more than {{ min($availableSeats, $bookingLimit) }} employees for this session.</p>
                    </div>
                    <button
                        type="submit"
                        x-bind:disabled="selected.length === 0 || selected.length > availableSeats"
                        class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] disabled:opacity-50 px-5 py-3 text-sm font-bold text-[#101010] min-h-[46px]"
                    >
                        Submit Corporate Registration
                    </button>
                </div>
            </form>
        </div>
    @endif
</x-company-layout>
