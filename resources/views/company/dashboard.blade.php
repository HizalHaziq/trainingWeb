<x-company-layout title="Company Dashboard" :coordinator="$coordinator" :company="$company">
    <!-- Welcome & Quick Actions -->
    <div class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-[#1f2328]">Welcome, {{ $coordinator->user->name }}</h2>
            <p class="mt-1 text-sm text-slate-600">
                Managing <strong>{{ $company->name }}</strong>
                @if($company->registration_number)
                    <span class="text-slate-400">&middot;</span> SSM {{ $company->registration_number }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @if($coordinator->role->canRegisterTraining())
                <a href="{{ route('company.trainings.register') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2.5 text-sm font-bold text-[#101010] min-h-[44px]">
                    Register Employees for Training
                </a>
            @endif
            @if($coordinator->role->canManageEmployees())
                <a href="{{ route('company.employees.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-[#1f2328] min-h-[44px]">
                    Add Employee
                </a>
            @endif
            <a href="{{ route('company.certificates.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-[#1f2328] min-h-[44px]">
                Employee Certificates
            </a>
        </div>
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('company.employees.index') }}" class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 hover:border-[#fdb61a] transition-colors">
            <p class="text-xs font-semibold text-slate-500">Active Employees</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-[#1f2328]">{{ $activeEmployeesCount }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $formerEmployeesCount }} former archived</p>
        </a>
        <a href="{{ route('company.registrations.upcoming') }}" class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 hover:border-[#fdb61a] transition-colors">
            <p class="text-xs font-semibold text-slate-500">Pending MIROS Approval</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-amber-700">{{ $pendingApprovalsCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Corporate bookings awaiting review</p>
        </a>
        <a href="{{ route('company.registrations.history') }}" class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 hover:border-[#fdb61a] transition-colors">
            <p class="text-xs font-semibold text-slate-500">Total Company Bookings</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-[#1f2328]">{{ $totalRegistrationsCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Across all training years</p>
        </a>
        <a href="{{ route('company.certificates.index') }}" class="rounded-xl bg-white border border-slate-200 p-4 sm:p-5 hover:border-[#fdb61a] transition-colors">
            <p class="text-xs font-semibold text-slate-500">Authorized Certificates</p>
            <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-700">{{ $validCertificatesCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Available for secure download</p>
        </a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- Upcoming Company Trainings -->
        <section class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                <h3 class="text-base font-bold text-[#1f2328]">Upcoming Company Training</h3>
                <a href="{{ route('company.registrations.upcoming') }}" class="text-xs font-semibold text-[#2169aa] hover:underline">View all</a>
            </div>
            @if($upcomingRegistrations->isEmpty())
                <div class="p-6 text-center text-sm text-slate-500">
                    <p>No upcoming company training bookings yet.</p>
                    @if($coordinator->role->canRegisterTraining())
                        <a href="{{ route('company.trainings.index') }}" class="mt-3 inline-flex items-center rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-3.5 py-2 text-xs font-bold !text-[#101010]">Browse Available Training</a>
                    @endif
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($upcomingRegistrations as $reg)
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#1f2328] truncate">{{ $reg->session?->training?->title ?? 'Training Session' }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $reg->session?->starts_at?->timezone(config('training.display_timezone'))->format('d M Y') }}
                                    &middot; {{ $reg->seat_count }} employee(s) &middot; <span class="font-mono">{{ $reg->reference }}</span>
                                </p>
                            </div>
                            <span class="inline-flex self-start sm:self-center rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                                {{ str($reg->status->value)->replace('_', ' ')->title() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Recent Authorized Certificates -->
        <section class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                <h3 class="text-base font-bold text-[#1f2328]">Recent Authorized Certificates</h3>
                <a href="{{ route('company.certificates.index') }}" class="text-xs font-semibold text-[#2169aa] hover:underline">Manage &amp; Download</a>
            </div>
            @if($recentCertificates->isEmpty())
                <div class="p-6 text-center text-sm text-slate-500">
                    No issued certificates yet for your company-sponsored trainings.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentCertificates as $cert)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#1f2328] truncate">{{ $cert->snapshot['participant_name'] ?? $cert->participant?->full_name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $cert->snapshot['training_title'] ?? $cert->training?->title }} &middot; <span class="font-mono">{{ $cert->number }}</span></p>
                            </div>
                            @if(! $cert->isRevoked())
                                <a href="{{ route('company.certificates.download', $cert) }}" class="shrink-0 inline-flex items-center rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-[#1f2328]">
                                    Download PDF
                                </a>
                            @else
                                <span class="shrink-0 inline-flex rounded-full bg-red-50 border border-red-200 px-2.5 py-0.5 text-xs font-semibold text-red-700">Revoked</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-company-layout>
