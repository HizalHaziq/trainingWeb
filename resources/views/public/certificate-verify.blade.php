<x-public-layout :title="'Verify Certificate: ' . $certificate->number" description="Check the current status and recorded details of a training certificate.">
    <div class="mx-auto max-w-3xl py-12 px-4 sm:px-6 lg:px-8">
        {{-- Verification Status Banner --}}
        @if($status === 'valid')
            <div class="mb-8 rounded-2xl border border-[var(--color-success)] bg-[var(--color-success-soft)] p-6 text-[var(--color-success)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="shrink-0 text-[var(--color-success)]">
                        <x-heroicon-s-check-badge class="size-7" />
                    </div>
                    <div>
                        <h1 class="mt-1.5 text-xl font-bold tracking-tight text-[var(--color-success)]">Valid certificate</h1>
                        <p class="text-sm text-[var(--color-success)] mt-0.5">This certificate is recorded as valid in {{ config('app.name') }}.</p>
                    </div>
                </div>
                <a href="{{ route('certificates.my') }}" class="button-primary text-sm shrink-0 self-start sm:self-auto py-2.5 px-4 whitespace-nowrap">
                    <x-heroicon-o-arrow-down-tray class="size-4 mr-1.5" />
                    My certificates
                </a>
            </div>
        @elseif($status === 'revoked')
            <div class="mb-8 rounded-2xl border border-[var(--color-error)] bg-[var(--color-error-soft)] p-6 text-[var(--color-error)] flex items-start gap-4">
                <div class="shrink-0 text-[var(--color-error)]">
                    <x-heroicon-s-x-circle class="size-7" />
                </div>
                <div>
                    <h1 class="mt-1.5 text-xl font-bold tracking-tight text-[var(--color-error)]">Certificate revoked</h1>
                    <p class="text-sm text-[var(--color-error)] mt-0.5">This certificate was revoked on <strong class="font-semibold">{{ $revokedDate }}</strong>.</p>
                    @if($revocationReason)
                        <div class="mt-3 rounded-lg border border-[var(--color-error)] bg-[var(--color-surface)] p-3 text-sm text-[var(--color-error)]">
                            <span class="font-bold">Reason for revocation:</span> {{ $revocationReason }}
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="mb-8 rounded-2xl border border-[var(--color-warning)] bg-[var(--color-warning-soft)] p-6 text-[var(--color-warning)] flex items-start gap-4">
                <div class="shrink-0 text-[var(--color-warning)]">
                    <x-heroicon-s-clock class="size-7" />
                </div>
                <div>
                    <h1 class="mt-1.5 text-xl font-bold tracking-tight text-[var(--color-warning)]">Certificate expired</h1>
                    <p class="text-sm text-[var(--color-warning)] mt-0.5">This certificate expired on <strong class="font-semibold">{{ $expiresDate }}</strong> and is no longer active.</p>
                </div>
            </div>
        @endif

        {{-- Main Credential Details Card --}}
        <div class="card-surface p-6 sm:p-10 relative overflow-hidden">

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--color-rule)] pb-6">
                <div>
                    <p class="text-sm font-semibold text-[var(--color-muted)]">Certificate number</p>
                    <p class="mt-1 break-all text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)] tabular-nums">{{ $certificate->number }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($status === 'valid')
                        <span class="badge-success text-sm px-3 py-1">Valid and active</span>
                    @elseif($status === 'revoked')
                        <span class="badge-danger text-sm px-3 py-1">Revoked</span>
                    @else
                        <span class="badge-warning text-sm px-3 py-1">Expired</span>
                    @endif
                </div>
            </div>

            <div class="mt-8 space-y-6">
                {{-- Recipient & Program Details --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)]/40 p-4">
                        <span class="text-sm font-medium text-[var(--color-muted)] block">Participant</span>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="text-base font-bold text-[var(--color-ink)]">{{ $maskedName }}</span>
                            <span class="badge-neutral text-sm" title="Recipient identity protected for privacy">Name masked</span>
                        </div>
                        @if($companyName)
                            <p class="mt-1 text-sm text-[var(--color-muted)]">Affiliation: <strong class="text-[var(--color-ink)]">{{ $companyName }}</strong></p>
                        @endif
                    </div>

                    <div class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)]/40 p-4">
                        <span class="text-sm font-medium text-[var(--color-muted)] block">Training programme</span>
                        <p class="mt-1 text-lg font-bold text-[var(--color-ink)]">{{ $trainingTitle }}</p>
                        @if($certificate->training?->category)
                            <p class="mt-1 text-sm text-[var(--color-muted)]">Category: {{ $certificate->training->category->name }}</p>
                        @endif
                    </div>
                </div>

                {{-- Schedule & Dates --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-b border-[var(--color-rule)] py-6 text-sm">
                    <div>
                        <span class="font-medium text-[var(--color-muted)] block">Training dates</span>
                        <p class="mt-1 font-semibold text-[var(--color-ink)]">{{ $sessionDates ?? 'Completed' }}</p>
                        @if($durationHours > 0)
                            <p class="text-sm text-[var(--color-muted)] mt-0.5">{{ $durationHours }} training hours</p>
                        @endif
                    </div>
                    <div>
                        <span class="font-medium text-[var(--color-muted)] block">Issue date</span>
                        <p class="mt-1 font-semibold text-[var(--color-ink)]">{{ $issuedDate }}</p>
                    </div>
                    <div>
                        <span class="font-medium text-[var(--color-muted)] block">Expiry date</span>
                        <p class="mt-1 font-semibold text-[var(--color-ink)]">{{ $expiresDate ?? 'No expiry date' }}</p>
                    </div>
                </div>

                {{-- Signatory & Governance --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="font-medium text-[var(--color-muted)] block">Instructor</span>
                        <p class="mt-1 font-bold text-[var(--color-ink)]">{{ $instructorName }}</p>
                    </div>
                    <div>
                        <span class="font-medium text-[var(--color-muted)] block">Recorded signatory</span>
                        <p class="mt-1 font-bold text-[var(--color-ink)]">{{ $signatoryName }}</p>
                        <p class="text-sm text-[var(--color-muted)]">{{ $signatoryTitle }}</p>
                    </div>
                </div>

                {{-- Security & Verification Meta --}}
                <div class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)]/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-[var(--color-muted)]">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-shield-check class="size-5 text-[var(--color-success)] shrink-0" />
                        <span>Verification reference: <span class="text-sm text-[var(--color-ink)]">{{ substr($certificate->verification_token, 0, 8) }}…{{ substr($certificate->verification_token, -8) }}</span></span>
                    </div>
                    <span>Downloads: <strong class="text-[var(--color-ink)]">{{ $certificate->download_count }}</strong></span>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-[var(--color-rule)] flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('trainings.index') }}" class="btn-secondary text-sm whitespace-nowrap">
                    <x-heroicon-o-arrow-left class="size-4 mr-1.5" />
                    Explore training programmes
                </a>
                <div class="flex items-center gap-3">
                    <a href="{{ route('certificates.my') }}" class="text-link text-sm">
                        My Certificates
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
