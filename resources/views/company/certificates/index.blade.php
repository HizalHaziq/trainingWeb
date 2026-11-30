<x-company-layout :title="$downloadsMode ? 'Download Certificates' : 'Employee Certificates'" :coordinator="$coordinator" :company="$company">
    <div
        x-data="{
            selectedIds: [],
            eligiblePageIds: @js($certificates->getCollection()->reject(fn ($c) => $c->isRevoked())->pluck('id')->values()->all()),
            togglePageAll() {
                if (this.selectedIds.length === this.eligiblePageIds.length) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.eligiblePageIds];
                }
            }
        }"
        class="space-y-5"
    >
        <!-- Filter & Bulk ZIP Bar -->
        <div class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <form method="GET" action="{{ route('company.certificates.index') }}" class="flex flex-col sm:flex-row flex-1 gap-3">
                    <div class="flex-1 min-w-0">
                        <label for="cert-search" class="block text-xs font-semibold text-slate-600 mb-1">Search certificates</label>
                        <input id="cert-search" name="q" type="search" value="{{ $search }}" placeholder="Employee name, programme, or certificate number..." class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm min-h-[42px]">
                    </div>
                    <div class="sm:w-40">
                        <label for="roster-filter" class="block text-xs font-semibold text-slate-600 mb-1">Employee Roster</label>
                        <select id="roster-filter" name="roster" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]">
                            <option value="all" @selected($rosterFilter === 'all')>All Sponsored</option>
                            <option value="active" @selected($rosterFilter === 'active')>Active Employees</option>
                            <option value="former" @selected($rosterFilter === 'former')>Former Employees</option>
                        </select>
                    </div>
                    <div class="sm:w-36">
                        <label for="status-filter" class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                        <select id="status-filter" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]">
                            <option value="">All Statuses</option>
                            <option value="valid" @selected($selectedStatus === 'valid')>Valid</option>
                            <option value="expired" @selected($selectedStatus === 'expired')>Expired</option>
                            <option value="revoked" @selected($selectedStatus === 'revoked')>Revoked</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="rounded-lg bg-[#141618] px-4 py-2 text-sm font-semibold text-white min-h-[42px]">Filter</button>
                    </div>
                </form>

                @if(count($allValidIds) > 0)
                    <form method="POST" action="{{ route('company.certificates.download-zip') }}" class="shrink-0">
                        @csrf
                        @foreach(array_slice($allValidIds, 0, 100) as $vid)
                            <input type="hidden" name="certificate_ids[]" value="{{ $vid }}">
                        @endforeach
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2 text-sm font-bold text-[#101010] min-h-[42px]">
                            Download All Valid (ZIP)
                        </button>
                    </form>
                @endif
            </div>

            <p class="text-xs text-slate-500">Only certificates from training registrations legitimately sponsored by <strong>{{ $company->name }}</strong> are accessible here. Revoked certificates are marked clearly and excluded from active ZIP bundles.</p>
        </div>

        <!-- Bulk Selected ZIP Form + Table -->
        <form method="POST" action="{{ route('company.certificates.download-zip') }}" class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            @csrf

            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 text-xs text-slate-700">
                    <button type="button" x-on:click="togglePageAll()" class="font-semibold text-[#2169aa] hover:underline">Select / Clear Page</button>
                    <span class="text-slate-400">&middot;</span>
                    <span x-text="selectedIds.length + ' selected'">0 selected</span>
                </div>
                <button
                    type="submit"
                    x-bind:disabled="selectedIds.length === 0"
                    class="rounded-lg bg-[#141618] hover:bg-slate-800 disabled:opacity-40 px-3.5 py-1.5 text-xs font-semibold text-white min-h-[36px]"
                >
                    Download Selected as ZIP
                </button>
            </div>

            @if($certificates->isEmpty())
                <div class="p-10 text-center text-sm text-slate-500">
                    No authorized certificates match your search criteria.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs font-semibold text-slate-600">
                            <tr>
                                <th scope="col" class="py-3 px-4 w-10"><span class="sr-only">Select</span></th>
                                <th scope="col" class="py-3 px-4">Employee</th>
                                <th scope="col" class="py-3 px-4">Training Programme &amp; Date</th>
                                <th scope="col" class="py-3 px-4">Certificate #</th>
                                <th scope="col" class="py-3 px-4">Issued</th>
                                <th scope="col" class="py-3 px-4">Status</th>
                                <th scope="col" class="py-3 px-4 text-right">Download</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($certificates as $cert)
                                @php
                                    $isFormer = in_array($cert->participant_id, $formerParticipantIds, true)
                                        && ! in_array($cert->participant_id, $activeParticipantIds, true);
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4">
                                        @if(! $cert->isRevoked())
                                            <input type="checkbox" name="certificate_ids[]" value="{{ $cert->id }}" x-model.number="selectedIds" aria-label="Select certificate {{ $cert->number }}" class="rounded border-slate-300 h-4 w-4">
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-[#1f2328]">{{ $cert->snapshot['participant_name'] ?? $cert->participant?->full_name }}</p>
                                        @if($isFormer)
                                            <span class="inline-flex mt-0.5 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">Former Employee · Sponsored Record</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-medium text-[#1f2328]">{{ $cert->snapshot['training_title'] ?? $cert->training?->title }}</p>
                                        <p class="text-xs text-slate-500">{{ $cert->snapshot['session_dates'] ?? $cert->session?->starts_at?->format('d M Y') }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-mono text-xs font-bold text-[#1f2328]">{{ $cert->number }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $cert->resolvedSourceType()->label() }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-600 whitespace-nowrap">
                                        {{ $cert->issued_at?->format('d M Y') }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($cert->isRevoked())
                                            <span class="inline-flex rounded-full bg-red-50 border border-red-200 px-2.5 py-0.5 text-xs font-semibold text-red-700">Revoked</span>
                                        @elseif($cert->isExpired())
                                            <span class="inline-flex rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Expired</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Valid</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        @if(! $cert->isRevoked())
                                            <a href="{{ route('company.certificates.download', $cert) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-[#1f2328]">
                                                Download PDF
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">Unavailable</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-4 py-3 border-t border-slate-200">{{ $certificates->links() }}</div>
            @endif
        </form>
    </div>
</x-company-layout>
