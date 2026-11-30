<x-company-layout title="Employee Training Record" :coordinator="$coordinator" :company="$company">
    <div class="rounded-xl bg-white border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-xl font-bold text-[#1f2328]">{{ $employee->displayName() }}</h2>
                <span @class([
                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold',
                    'bg-emerald-50 text-emerald-800 border border-emerald-200' => $employee->isActive(),
                    'bg-slate-100 text-slate-700 border border-slate-200' => $employee->isFormer(),
                ])>{{ $employee->status->label() }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-600">
                {{ $employee->displayJobTitle() ?: 'Employee' }}
                @if($employee->department) &middot; {{ $employee->department }} @endif
                &middot; {{ $employee->displayEmail() }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($certificates->filter(fn ($c) => ! $c->isRevoked())->isNotEmpty())
                <a href="{{ route('company.employees.certificates.download', $employee) }}" class="rounded-lg bg-[#fdb61a] hover:bg-[#eaa40d] px-4 py-2 text-sm font-bold text-[#101010] min-h-[42px] inline-flex items-center">
                    Download Certificates
                </a>
            @endif
            <a href="{{ $employee->isActive() ? route('company.employees.index') : route('company.employees.former') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 min-h-[42px] inline-flex items-center">
                Back to List
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-base font-bold text-[#1f2328]">Company-Sponsored Training History</h3>
                <p class="text-xs text-slate-500 mt-0.5">Displays only registrations legitimately sponsored by {{ $company->name }}.</p>
            </div>
            @if($sponsoredRegistrations->isEmpty())
                <div class="p-6 text-sm text-slate-500 text-center">No training registrations sponsored by your company yet.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($sponsoredRegistrations as $rp)
                        <div class="px-5 py-3.5 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-[#1f2328]">{{ $rp->registration->session?->training?->title }}</p>
                                <span class="text-xs font-semibold rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">{{ str($rp->registration->status->value)->replace('_', ' ')->title() }}</span>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $rp->registration->session?->starts_at?->timezone(config('training.display_timezone'))->format('d M Y') }}
                                &middot; Ref: <span class="font-mono">{{ $rp->registration->reference }}</span>
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-xl bg-white border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-base font-bold text-[#1f2328]">Authorized Certificates</h3>
                <p class="text-xs text-slate-500 mt-0.5">Certificates issued for trainings sponsored by {{ $company->name }}.</p>
            </div>
            @if($certificates->isEmpty())
                <div class="p-6 text-sm text-slate-500 text-center">No authorized certificates available yet.</div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($certificates as $cert)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#1f2328] truncate">{{ $cert->snapshot['training_title'] ?? $cert->training?->title }}</p>
                                <p class="text-xs text-slate-500">
                                    <span class="font-mono">{{ $cert->number }}</span>
                                    &middot; Issued {{ $cert->issued_at?->format('d M Y') }}
                                    &middot; {{ $cert->resolvedSourceType()->label() }}
                                </p>
                            </div>
                            @if(! $cert->isRevoked())
                                <a href="{{ route('company.certificates.download', $cert) }}" class="shrink-0 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-[#1f2328]">
                                    Download PDF
                                </a>
                            @else
                                <span class="shrink-0 rounded-full bg-red-50 border border-red-200 px-2.5 py-0.5 text-xs font-semibold text-red-700">Revoked</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-company-layout>
