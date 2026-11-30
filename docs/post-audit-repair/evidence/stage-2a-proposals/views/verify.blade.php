<x-public-layout title="Certificate Verification" description="Verify the authenticity and version status of an official training certificate.">
    <div class="mx-auto max-w-3xl py-10 px-4 sm:px-6 lg:px-8">
        <div class="card-surface overflow-hidden shadow-sm">
            @if($status === 'valid')
                <div class="bg-[var(--color-success)] p-6 sm:p-8 text-white">
                    <div class="flex items-center gap-4">
                        <div class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/15 backdrop-blur-xs">
                            <x-heroicon-o-shield-check class="size-8 text-white" />
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-white/20 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider">
                                Authentic Credential @if($version > 1) · Version {{ $version }} @endif
                            </span>
                            <h1 class="mt-1 text-xl sm:text-2xl font-bold tracking-tight">Valid Certificate of Completion</h1>
                            <p class="mt-0.5 text-xs text-white/90">Verified directly against our official training registry.</p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'superseded')
                <div class="p-6 sm:p-8 text-white" style="background-color: #92400e; color: #ffffff;">
                    <div class="flex items-center gap-4">
                        <div class="grid size-14 shrink-0 place-items-center rounded-2xl" style="background-color: rgba(255,255,255,0.16);">
                            <x-heroicon-o-arrow-path class="size-8 text-white" />
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider" style="background-color: rgba(255,255,255,0.22); color: #ffffff;">
                                Historical Version (v{{ $version }})
                            </span>
                            <h1 class="mt-1 text-xl sm:text-2xl font-bold tracking-tight" style="color: #ffffff;">Superseded Certificate</h1>
                            <p class="mt-0.5 text-xs" style="color: rgba(255,255,255,0.92);">
                                This certificate has been replaced by an authorized reissue on {{ $supersededDate ?? 'file' }} (not revoked).
                            </p>
                        </div>
                    </div>
                </div>
            @elseif($status === 'revoked')
                <div class="bg-[var(--color-error)] p-6 sm:p-8 text-white">
                    <div class="flex items-center gap-4">
                        <div class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/15 backdrop-blur-xs">
                            <x-heroicon-o-x-circle class="size-8 text-white" />
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-white/20 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider">
                                Credential Revoked @if($version > 1) · Version {{ $version }} @endif
                            </span>
                            <h1 class="mt-1 text-xl sm:text-2xl font-bold tracking-tight">Certificate Officially Revoked</h1>
                            <p class="mt-0.5 text-xs text-white/90">This certificate was permanently revoked on {{ $revokedDate }}.</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-[var(--color-warning)] p-6 sm:p-8 text-white">
                    <div class="flex items-center gap-4">
                        <div class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/15 backdrop-blur-xs">
                            <x-heroicon-o-clock class="size-8 text-white" />
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-white/20 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider">
                                Validity Expired
                            </span>
                            <h1 class="mt-1 text-xl sm:text-2xl font-bold tracking-tight">Certificate Expired</h1>
                            <p class="mt-0.5 text-xs text-white/90">Credential completed on {{ $issuedDate }}, validity expired on {{ $expiresDate }}.</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="p-6 sm:p-8 space-y-6">
                @if($status === 'superseded')
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs sm:text-sm text-amber-950" data-superseded-notice>
                        <p class="font-bold">Notice of Authorized Replacement</p>
                        <p class="mt-1">
                            Certificate <span class="font-mono font-semibold">{{ $certificate->number }}</span> (Version {{ $version }}) was superseded on {{ $supersededDate ?? 'record' }}.
                            @if($successorNumber && $successorVerificationToken)
                                Current active replacement:
                                <a href="{{ route('stage2a.verify', ['verificationToken' => $successorVerificationToken]) }}" class="font-mono font-bold underline" data-successor-verify-link>
                                    {{ $successorNumber }}
                                </a>.
                            @endif
                        </p>
                    </div>
                @endif

                @if($status === 'revoked' && $revocationReason)
                    <div class="rounded-xl border border-[var(--color-error)] bg-[var(--color-error-soft)] p-4 text-xs sm:text-sm text-[var(--color-error)]">
                        <p class="font-bold">Official Revocation Notice</p>
                        <p class="mt-1">{{ $revocationReason }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 border-b border-[var(--color-rule)] pb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-muted)]">Participant (Privacy Protected)</span>
                        <p class="mt-1 text-base font-bold text-[var(--color-ink)]">{{ $maskedName }}</p>
                        @if($companyName)
                            <p class="mt-0.5 text-xs text-[var(--color-muted)]">Organization: {{ $companyName }}</p>
                        @endif
                    </div>
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-muted)]">Certificate Number</span>
                        <p class="mt-1 font-mono text-base font-bold text-[var(--color-accent)] tabular-nums">{{ $certificate->number }}</p>
                        <p class="mt-0.5 text-xs text-[var(--color-muted)]">Version {{ $version }} · Registry Authenticated</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-muted)]">Completed Training Programme</span>
                        <h2 class="mt-1 text-lg font-bold text-[var(--color-ink)]">{{ $trainingTitle }}</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl bg-[var(--color-paper-2)]/60 p-4 border border-[var(--color-rule)]">
                        <div>
                            <span class="text-xs font-bold uppercase text-[var(--color-muted)]">Session Dates</span>
                            <p class="mt-1 text-xs font-semibold text-[var(--color-ink)]">{{ $sessionDates ?? 'Completed' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold uppercase text-[var(--color-muted)]">Issued Date</span>
                            <p class="mt-1 text-xs font-semibold text-[var(--color-ink)]">{{ $issuedDate ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold uppercase text-[var(--color-muted)]">Validity</span>
                            <p class="mt-1 text-xs font-semibold text-[var(--color-ink)]">{{ $expiresDate ?? 'Lifetime' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
