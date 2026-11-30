@php
    /** @var \App\Models\Registration $record */
    $record = $record ?? $getRecord();
    $rows = $record->registrationParticipants;
@endphp

@if ($rows->isEmpty())
    <p class="text-sm text-[var(--color-muted)]">No participant records are attached to this registration.</p>
@else
    <div class="overflow-x-auto rounded-lg border border-[var(--color-rule)]">
        <table class="w-full text-left text-sm">
            <thead class="bg-[var(--color-paper-2)] border-b border-[var(--color-rule)] text-xs font-semibold text-[var(--color-ink)]">
                <tr>
                    <th scope="col" class="py-2.5 px-3.5 w-10">#</th>
                    <th scope="col" class="py-2.5 px-3.5">Participant Name</th>
                    <th scope="col" class="hidden sm:table-cell py-2.5 px-3.5">Email</th>
                    <th scope="col" class="hidden md:table-cell py-2.5 px-3.5">Contact Number</th>
                    <th scope="col" class="hidden lg:table-cell py-2.5 px-3.5">Position / Department</th>
                    <th scope="col" class="py-2.5 px-3.5 text-right">Seat Fee</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-rule)] bg-[var(--color-surface)]">
                @foreach ($rows as $index => $rp)
                    @php
                        $person = $rp->participant;
                    @endphp
                    <tr class="align-top">
                        <td class="py-3 px-3.5 text-xs font-semibold text-[var(--color-muted)] tabular-nums">{{ $index + 1 }}</td>
                        <td class="py-3 px-3.5">
                            <p class="font-semibold text-[var(--color-ink)] break-words">{{ $person?->full_name ?? 'Participant' }}</p>
                            <div class="mt-1 space-y-0.5 text-xs text-[var(--color-muted)] lg:hidden">
                                @if (filled($person?->email))
                                    <p class="sm:hidden break-all">{{ $person->email }}</p>
                                @endif
                                @if (filled($person?->phone))
                                    <p class="md:hidden">{{ $person->phone }}</p>
                                @endif
                                @if (filled($person?->job_title))
                                    <p>{{ $person->job_title }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="hidden sm:table-cell py-3 px-3.5 text-xs sm:text-sm text-[var(--color-ink)] break-all">{{ $person?->email ?? '—' }}</td>
                        <td class="hidden md:table-cell py-3 px-3.5 text-sm text-[var(--color-ink)] whitespace-nowrap">{{ $person?->phone ?: '—' }}</td>
                        <td class="hidden lg:table-cell py-3 px-3.5 text-sm text-[var(--color-ink)] break-words">{{ $person?->job_title ?: '—' }}</td>
                        <td class="py-3 px-3.5 text-right font-semibold text-[var(--color-ink)] whitespace-nowrap tabular-nums">
                            RM {{ number_format(((int) $rp->fee_cents) / 100, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
