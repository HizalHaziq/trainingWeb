<x-company-layout title="Available Training" :coordinator="$coordinator" :company="$company">
    <div class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">Select any open MIROS training session to register multiple employees directly from your existing roster.</p>
        <form method="GET" action="{{ route('company.trainings.index') }}" class="flex gap-2 shrink-0">
            <input name="q" type="search" value="{{ $search }}" placeholder="Search programmes..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
            <button type="submit" class="rounded-lg bg-[#141618] px-3.5 py-2 text-sm font-semibold text-white min-h-[42px]">Search</button>
        </form>
    </div>

    @if($sessions->isEmpty())
        <div class="rounded-xl bg-white border border-slate-200 p-10 text-center text-sm text-slate-500">
            No open upcoming training sessions match your search right now.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($sessions as $session)
                @php
                    $reserved = (int) ($session->reserved_seats ?? 0);
                    $remaining = max(0, $session->capacity - $reserved);
                    $feeCents = $session->fee_cents ?? $session->training->promotional_fee_cents ?? $session->training->fee_cents;
                @endphp
                <article class="rounded-xl bg-white border border-slate-200 p-5 flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-[#865000]">{{ $session->training->category?->name ?? 'MIROS Programme' }}</span>
                            <span @class([
                                'rounded-full px-2.5 py-0.5 font-semibold',
                                'bg-emerald-50 text-emerald-800 border border-emerald-200' => $remaining > 0,
                                'bg-red-50 text-red-700 border border-red-200' => $remaining === 0,
                            ])>{{ $remaining }} of {{ $session->capacity }} seats left</span>
                        </div>
                        <h2 class="text-base font-bold text-[#1f2328]">{{ $session->training->title }}</h2>
                        <div class="text-xs text-slate-600 space-y-1">
                            <p><strong>Dates:</strong> {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }} – {{ $session->ends_at->timezone(config('training.display_timezone'))->format('d M Y') }}</p>
                            <p><strong>Venue:</strong> {{ $session->venue?->name ?? 'MIROS Training Centre' }}</p>
                            <p><strong>Registration Deadline:</strong> {{ $session->registration_deadline->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                        <span class="text-sm font-bold text-[#1f2328] tabular-nums">
                            {{ $feeCents === 0 ? 'Free' : 'RM '.number_format($feeCents / 100, 2).' / seat' }}
                        </span>
                        @if($coordinator->role->canRegisterTraining() && $remaining > 0)
                            <a href="{{ route('company.trainings.register-session', $session) }}" class="inline-flex items-center rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2 text-xs font-bold text-[#101010] min-h-[40px]">
                                Register Employees
                            </a>
                        @elseif($remaining === 0)
                            <span class="text-xs font-semibold text-red-700">Fully booked</span>
                        @endif
                    </div>
                    @if($coordinator->role->canRegisterTraining() && $remaining < min($session->capacity, \App\Services\CompanyPortalBookingService::participantLimit()) && \App\Models\TrainingWaitlistEntry::isAvailable())
                        <form method="POST" action="{{ route('company.waitlist.join', $session) }}" class="flex flex-wrap items-end gap-3 border-t border-slate-200 pt-3">
                            @csrf
                            <div>
                                <label class="block text-sm font-semibold" for="waitlist-{{ $session->id }}">Seats requested</label>
                                <input id="waitlist-{{ $session->id }}" type="number" name="quantity" value="{{ $remaining + 1 }}"
                                    min="{{ $remaining + 1 }}" max="{{ min($session->capacity, \App\Services\CompanyPortalBookingService::participantLimit()) }}"
                                    required class="mt-1 min-h-11 w-28 rounded border border-slate-400 px-3 dark:bg-slate-900">
                            </div>
                            <button class="min-h-11 rounded border border-current px-4 text-sm font-semibold" type="submit">Join group waitlist</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
        <div>{{ $sessions->links() }}</div>
    @endif
</x-company-layout>
