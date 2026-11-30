<x-company-layout title="Former Employees" :coordinator="$coordinator" :company="$company">
    <div class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-sm text-slate-600">Employees removed from your active roster are archived here. Historical MIROS training records and legitimately sponsored certificates remain preserved.</p>
        <form method="GET" action="{{ route('company.employees.former') }}" class="flex w-full sm:w-auto gap-2 shrink-0">
            <input name="q" type="search" value="{{ $search }}" aria-label="Search former employees" placeholder="Search former employees..." class="flex-1 min-w-0 sm:w-56 rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
            <button type="submit" class="rounded-lg bg-[#141618] px-3.5 py-2 text-sm font-semibold text-white min-h-[42px] shrink-0">Search</button>
        </form>
    </div>

    @error('reason')
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
            {{ $message }}
        </div>
    @enderror

    <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
        @if($employees->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                No former employees are archived for your company.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                        <tr>
                            <th scope="col" class="py-3 px-4">Employee</th>
                            <th scope="col" class="hidden xl:table-cell py-3 px-4">Removed On</th>
                            <th scope="col" class="hidden xl:table-cell py-3 px-4">Reason</th>
                            <th scope="col" class="hidden lg:table-cell py-3 px-4">Sponsored History</th>
                            <th scope="col" class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($employees as $emp)
                            @php
                                $certCount = (int) ($certCountsByParticipant[$emp->participant_id] ?? 0);
                                $trainingCount = (int) ($trainingCountsByParticipant[$emp->participant_id] ?? 0);
                                $removedAtLabel = $emp->ended_at?->timezone(config('training.display_timezone'))->format('d M Y, H:i') ?? '—';
                                $reasonLabel = $emp->removal_reason ?: 'Removed from active roster';
                            @endphp
                            <tr class="hover:bg-slate-50/70 align-top">
                                <td class="py-3.5 px-4 min-w-0">
                                    <p class="font-semibold text-[#1f2328] break-words">{{ $emp->displayName() }}</p>
                                    <p class="text-xs text-slate-500 break-all">{{ $emp->displayEmail() }}</p>
                                    <div class="mt-1.5 space-y-0.5 text-xs text-slate-600 xl:hidden">
                                        <p>Removed: {{ $removedAtLabel }}</p>
                                        <p class="break-words">{{ $reasonLabel }}</p>
                                        <p class="lg:hidden text-slate-700">{{ $trainingCount }} training(s) &middot; {{ $certCount }} valid certificate(s)</p>
                                    </div>
                                </td>
                                <td class="hidden xl:table-cell py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $removedAtLabel }}
                                </td>
                                <td class="hidden xl:table-cell py-3.5 px-4 text-xs text-slate-600 max-w-xs break-words">
                                    {{ $reasonLabel }}
                                </td>
                                <td class="hidden lg:table-cell py-3.5 px-4 text-xs text-slate-700 whitespace-nowrap">
                                    {{ $trainingCount }} training(s) &middot; {{ $certCount }} valid certificate(s)
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="flex flex-col items-end gap-2">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('company.employees.show', $emp) }}" class="rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                                                View Records
                                            </a>
                                            @if($certCount > 0)
                                                <a href="{{ route('company.employees.certificates.download', $emp) }}" class="rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 px-2.5 py-1.5 text-xs font-semibold text-amber-950">
                                                    Download Certificates
                                                </a>
                                            @endif
                                        </div>
                                        @if($coordinator->role->canManageCoordinators())
                                            <form method="POST" action="{{ route('company.employees.restore', $emp) }}" class="flex flex-wrap items-center justify-end gap-1.5 max-w-full">
                                                @csrf
                                                <label for="restore-reason-{{ $emp->id }}" class="sr-only">Reason for restoration</label>
                                                <input id="restore-reason-{{ $emp->id }}" name="reason" type="text" required maxlength="500" placeholder="Reason..." class="w-32 sm:w-44 min-w-0 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800">
                                                <button type="submit" class="rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1.5 text-xs font-semibold text-emerald-800">
                                                    Restore Active
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $employees->links() }}
            </div>
        @endif
    </div>
</x-company-layout>
