<x-company-layout title="Upcoming Training" :coordinator="$coordinator" :company="$company">
    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        @if($registrations->isEmpty())
            <div class="p-10 text-center space-y-3">
                <p class="text-base font-semibold text-[#1f2328]">No upcoming training registrations</p>
                <p class="text-sm text-slate-600">Select an open session and register employees from your company roster.</p>
                @if($coordinator->role->canRegisterTraining())
                    <a href="{{ route('company.trainings.register') }}" class="inline-flex items-center rounded-lg bg-[#fdb61a] px-4 py-2.5 text-sm font-bold text-[#101010]">Register Employees</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 px-4">Reference &amp; Programme</th>
                            <th scope="col" class="py-3 px-4">Session Dates</th>
                            <th scope="col" class="py-3 px-4">Employees</th>
                            <th scope="col" class="py-3 px-4">Total Fee</th>
                            <th scope="col" class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($registrations as $reg)
                            <tr>
                                <td class="py-3.5 px-4">
                                    <p class="font-semibold text-[#1f2328]">{{ $reg->session?->training?->title }}</p>
                                    <p class="text-xs font-mono text-slate-500 mt-0.5">{{ $reg->reference }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    {{ $reg->session?->starts_at?->timezone(config('training.display_timezone'))->format('d M Y') }}
                                    – {{ $reg->session?->ends_at?->timezone(config('training.display_timezone'))->format('d M Y') }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="text-xs font-semibold text-[#1f2328]">{{ $reg->seat_count }} participant(s)</p>
                                    <p class="text-xs text-slate-500 truncate max-w-xs">{{ $reg->registrationParticipants->map(fn ($rp) => $rp->participant?->full_name)->filter()->implode(', ') }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-sm font-semibold tabular-nums">{{ $reg->totalFeeLabel() }}
                                        @if($coordinator->role->canRegisterTraining() || $coordinator->canApproveBookings() || $coordinator->canManageBookingBilling())
                                            <a class="block text-xs font-semibold underline" href="{{ route('company.registrations.payment', $reg->reference) }}">Booking details</a>
                                        @endif</td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                                        {{ str($reg->status->value)->replace('_', ' ')->title() }}
                                    </span>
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
