<x-company-layout title="All Employees" :coordinator="$coordinator" :company="$company">
    <div
        x-data="{
            removeModalOpen: false,
            targetEmployeeId: null,
            targetEmployeeName: '',
            targetCertCount: 0,
            targetCertDownloadUrl: '',
            targetRemoveUrl: '',
            openRemoveModal(id, name, certCount, downloadUrl, removeUrl) {
                this.targetEmployeeId = id;
                this.targetEmployeeName = name;
                this.targetCertCount = certCount;
                this.targetCertDownloadUrl = downloadUrl;
                this.targetRemoveUrl = removeUrl;
                this.removeModalOpen = true;
            },
            closeRemoveModal() {
                this.removeModalOpen = false;
            }
        }"
        x-on:keydown.escape.window="closeRemoveModal()"
        class="space-y-5"
    >
        @if(session('csv_import_errors') && count(session('csv_import_errors')) > 0)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
                <p class="font-bold">Some CSV rows were skipped:</p>
                <ul class="mt-1 list-disc list-inside space-y-0.5">
                    @foreach(session('csv_import_errors') as $msg)
                        <li>{{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Toolbar & Search -->
        <div class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <form method="GET" action="{{ route('company.employees.index') }}" class="flex flex-col sm:flex-row flex-1 gap-3">
                <div class="flex-1 min-w-0">
                    <label for="employee-search" class="block text-xs font-semibold text-slate-600 mb-1">Search active employees</label>
                    <input id="employee-search" name="q" type="search" value="{{ $search }}" placeholder="Search by name, email, employee code, or job title..." class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm min-h-[42px]">
                </div>
                @if($departments->isNotEmpty())
                    <div class="sm:w-48">
                        <label for="department-filter" class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
                        <select id="department-filter" name="department" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm min-h-[42px]">
                            <option value="">All departments</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}" @selected($selectedDepartment === $dept)>{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-lg bg-[#141618] hover:bg-slate-800 px-4 py-2 text-sm font-semibold text-white min-h-[42px]">Filter</button>
                    @if($search !== '' || $selectedDepartment !== '')
                        <a href="{{ route('company.employees.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 min-h-[42px] inline-flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2.5">
                @if($coordinator->role->canRegisterTraining())
                    <a href="{{ route('company.trainings.register') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-sm font-semibold text-[#1f2328] min-h-[42px]">
                        Register for Training
                    </a>
                @endif
                @if($coordinator->role->canManageEmployees())
                    <a href="{{ route('company.employees.create') }}" class="inline-flex items-center rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2 text-sm font-bold text-[#101010] min-h-[42px]">
                        Add Employee
                    </a>
                @endif
            </div>
        </div>

        <!-- Active Employees Table -->
        <div class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            @if($employees->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <p class="text-base font-semibold text-[#1f2328]">No active employees found</p>
                    <p class="text-sm text-slate-600 max-w-md mx-auto">Add employees once to your company roster so you can select them quickly for every annual MIROS training programme without re-entering their details.</p>
                    @if($coordinator->role->canManageEmployees())
                        <a href="{{ route('company.employees.create') }}" class="inline-flex items-center rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2.5 text-sm font-bold text-[#101010]">Add First Employee</a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600">
                            <tr>
                                <th scope="col" class="py-3 px-4">Employee</th>
                                <th scope="col" class="py-3 px-4">Department &amp; Position</th>
                                <th scope="col" class="py-3 px-4">Sponsored Trainings</th>
                                <th scope="col" class="py-3 px-4">Certificates</th>
                                <th scope="col" class="py-3 px-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($employees as $emp)
                                @php
                                    $empCerts = $validCertsByParticipant->get($emp->participant_id, collect());
                                    $certCount = $empCerts->count();
                                    $trainingCount = (int) ($trainingCountsByParticipant[$emp->participant_id] ?? 0);
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4">
                                        <a href="{{ route('company.employees.show', $emp) }}" class="font-semibold text-[#1f2328] hover:text-[#865000] hover:underline">
                                            {{ $emp->displayName() }}
                                        </a>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            {{ $emp->displayEmail() }}
                                            @if($emp->employee_code)
                                                &middot; <span class="font-mono">{{ $emp->employee_code }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="text-sm text-[#1f2328]">{{ $emp->displayJobTitle() ?: '—' }}</div>
                                        <div class="text-xs text-slate-500">{{ $emp->department ?: 'General' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 tabular-nums">
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                            {{ $trainingCount }} {{ \Illuminate\Support\Str::plural('session', $trainingCount) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($certCount > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                {{ $certCount }} available
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-500">None yet</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <a href="{{ route('company.employees.show', $emp) }}" class="rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                                                History
                                            </a>
                                            @if($coordinator->role->canManageEmployees())
                                                <a href="{{ route('company.employees.edit', $emp) }}" class="rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                                                    Edit
                                                </a>
                                                <button
                                                    type="button"
                                                    data-delete-employee-btn
                                                    data-employee-id="{{ $emp->id }}"
                                                    data-cert-count="{{ $certCount }}"
                                                    x-on:click="openRemoveModal(
                                                        {{ $emp->id }},
                                                        @js($emp->displayName()),
                                                        {{ $certCount }},
                                                        @js(route('company.employees.certificates.download', $emp)),
                                                        @js(route('company.employees.destroy', $emp))
                                                    )"
                                                    class="rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 px-2.5 py-1.5 text-xs font-semibold text-red-700"
                                                >
                                                    Delete Employee
                                                </button>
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

        <!-- Accessible Remove Employee Confirmation Modal with Mandatory Certificate Reminder -->
        <div
            x-show="removeModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="remove-employee-modal-title"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white border border-slate-200 p-6 shadow-2xl space-y-4" x-on:click.stop>
                <div class="flex items-start justify-between gap-3">
                    <h2 id="remove-employee-modal-title" class="text-lg font-bold text-[#1f2328]">Remove Employee?</h2>
                    <button type="button" x-on:click="closeRemoveModal()" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close modal">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <p class="text-sm font-semibold text-[#1f2328]">Employee: <span x-text="targetEmployeeName"></span></p>

                <!-- Certificate Warning Variant (when employee HAS authorized certificates) -->
                <template x-if="targetCertCount > 0">
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 space-y-2.5 leading-relaxed">
                        <p>You are about to remove this employee from your company's active employee list.</p>
                        <p class="font-semibold">This employee has training certificates available (<span x-text="targetCertCount"></span> authorized certificate<span x-show="targetCertCount > 1">s</span>).</p>
                        <p>Please download any certificates your company is authorized to retain before proceeding.</p>
                        <p class="text-xs text-amber-900">Historical training records and certificates will remain securely stored in MIROS Training Portal.</p>
                    </div>
                </template>

                <!-- Simpler Variant (when employee has NO certificates) -->
                <template x-if="targetCertCount === 0">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 space-y-2">
                        <p>You are about to remove this employee from your company's active employee list.</p>
                        <p class="text-xs text-slate-600">They will be moved to Former Employees. Any historical training records will remain securely stored in MIROS Training Portal.</p>
                    </div>
                </template>

                <form method="POST" :action="targetRemoveUrl" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <div>
                        <label for="removal_reason" class="block text-xs font-semibold text-slate-600 mb-1">Reason for removal (optional)</label>
                        <input id="removal_reason" name="removal_reason" type="text" maxlength="500" placeholder="e.g., Resigned, contract ended, transferred" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm min-h-[42px]">
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 pt-2 border-t border-slate-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="targetCertCount > 0">
                                <a
                                    :href="targetCertDownloadUrl"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]"
                                >
                                    Download Certificates
                                </a>
                            </template>
                            <button
                                type="button"
                                x-on:click="closeRemoveModal()"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 min-h-[44px]"
                            >
                                Cancel
                            </button>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-red-600 hover:bg-red-700 px-4 py-2.5 text-sm font-bold text-white min-h-[44px]"
                        >
                            Remove Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-company-layout>
